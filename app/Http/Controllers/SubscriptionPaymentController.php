<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\TeamSubscription;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Exception;

class SubscriptionPaymentController extends Controller
{
    protected $subscriptionPaymentService;
    
    public function __construct(SubscriptionPaymentService $subscriptionPaymentService)
    {
        $this->subscriptionPaymentService = $subscriptionPaymentService;
    }
    
    /**
     * Exibe a página de checkout para upgrade/downgrade de plano
     */
    public function checkout(Request $request, SubscriptionPlan $plan)
    {
        $team = Auth::user()->currentTeam;
        $currentSubscription = $team->subscription;
        
        // Log para debug
        Log::info('CHECKOUT: Verificando acesso ao checkout', [
            'plan_id_solicitado' => $plan->id,
            'plan_name_solicitado' => $plan->name,
            'current_subscription_exists' => $currentSubscription ? true : false,
            'current_subscription_plan_id' => $currentSubscription?->subscription_plan_id,
            'current_subscription_plan_name' => $currentSubscription?->plan?->name,
            'team_id' => $team->id
        ]);
        
        // Verifica se o sistema de pagamento está configurado (sempre usa credenciais do tenant 1)
        if (!$this->subscriptionPaymentService->isConfigured()) {
            Log::warning('CHECKOUT: Sistema de pagamento não configurado para tenant administrador', [
                'current_team_id' => $team->id,
                'payment_tenant_id' => 1
            ]);
            return redirect()->route('admin.my-plan')->with('error', 'Sistema de pagamento temporariamente indisponível. Entre em contato com o suporte para mais informações.');
        }
        
        // Verifica se é um upgrade válido
        if ($currentSubscription && $currentSubscription->subscription_plan_id === $plan->id) {
            Log::info('CHECKOUT: Usuário já possui este plano - redirecionando', [
                'current_plan_id' => $currentSubscription->subscription_plan_id,
                'requested_plan_id' => $plan->id
            ]);
            return redirect()->route('admin.my-plan')->with('info', 'Você já possui este plano.');
        }
        
        // Calcula o valor proporcional se necessário
        $amount = $this->calculateProportionalAmount($currentSubscription, $plan);
        Log::info('CHECKOUT: Valor calculado', ['amount' => $amount]);
        
        // Obtém a chave pública do Mercado Pago
        $publicKey = $this->subscriptionPaymentService->getPublicKey();
        Log::info('CHECKOUT: Chave pública obtida', ['publicKey_exists' => !empty($publicKey)]);
        
        // Obter dados do usuário para preenchimento automático
        $user = Auth::user();
        Log::info('CHECKOUT: Dados do usuário obtidos', ['user_id' => $user->id]);
        
        Log::info('CHECKOUT: Renderizando página de checkout');
        
        $checkoutData = [
            'plan' => $plan,
            'currentSubscription' => $currentSubscription,
            'amount' => $amount,
            'publicKey' => $publicKey,
            'team' => $team,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone
            ]
        ];
        
        Log::info('CHECKOUT: Dados enviados para o frontend', [
            'plan_id' => $plan->id,
            'amount' => $amount,
            'publicKey_length' => strlen($publicKey ?? ''),
            'team_id' => $team->id,
            'has_user_data' => !empty($checkoutData['user'])
        ]);
        
        return Inertia::render('Subscription/Checkout', $checkoutData);
    }
    
    
    /**
     * Processa o pagamento via cartão de crédito
     */
    public function processCardPayment(Request $request)
    {
        Log::info('Pagamento cartão iniciado', [
            'plan_id' => $request->plan_id,
            'payment_method_id' => $request->payment_method_id,
            'installments' => $request->installments,
            'has_token' => !empty($request->token),
            'has_payer_data' => !empty($request->payer_email)
        ]);
        
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'token' => 'required|string',
            'payment_method_id' => 'required|string',
            'payer_email' => 'required|email',
            'payer_name' => 'required|string|max:255',
            'payer_document' => 'required|string|max:20',
            'payer_document_type' => 'required|string|in:CPF,CNPJ',
            'installments' => 'required|integer|min:1|max:12',
            'issuer' => 'nullable|string'
        ]);
        
        // Validar documento baseado no tipo
        $cleanDocument = preg_replace('/\D/', '', $request->payer_document);
        
        Log::info('Validando documento', [
            'tipo' => $request->payer_document_type,
            'documento_tamanho_original' => strlen($request->payer_document),
            'documento_tamanho_limpo' => strlen($cleanDocument)
        ]);
        
        if ($request->payer_document_type === 'CPF') {
            if (strlen($cleanDocument) !== 11 || !$this->isValidCPF($cleanDocument)) {
                return response()->json([
                    'success' => false,
                    'message' => 'CPF inválido ou com formato incorreto'
                ], 400);
            }
        }
        
        if ($request->payer_document_type === 'CNPJ') {
            if (strlen($cleanDocument) !== 14 || !$this->isValidCNPJ($cleanDocument)) {
                return response()->json([
                    'success' => false,
                    'message' => 'CNPJ inválido ou com formato incorreto'
                ], 400);
            }
        }
        
        try {
            DB::beginTransaction();
            
            $team = Auth::user()->currentTeam;
            $plan = SubscriptionPlan::findOrFail($request->plan_id);
            $amount = $this->calculateProportionalAmount($team->subscription, $plan);
            
            // Cria o registro de pagamento
            $payment = $this->createPaymentRecord($team, $plan, $amount, 'credit_card', [
                'payer_email' => $request->payer_email,
                'payer_name' => $request->payer_name,
                'payer_document' => $cleanDocument,
                'payer_document_type' => $request->payer_document_type,
                'payment_method_id' => $request->payment_method_id,
                'installments' => $request->installments,
                'issuer' => $request->issuer
            ]);
            
            // Prepara os dados do pagamento seguindo formato do exemplo oficial
            $nameParts = explode(' ', trim($request->payer_name));
            $firstName = $nameParts[0] ?? '';
            $lastName = implode(' ', array_slice($nameParts, 1)) ?: $firstName;
            
            $paymentData = [
                'transaction_amount' => $amount,
                'token' => $request->token,
                'description' => "Assinatura {$plan->name} - {$team->name}",
                'installments' => (int)$request->installments,
                'payment_method_id' => $request->payment_method_id,
                'payer' => [
                    'email' => $request->payer_email,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'identification' => [
                        'type' => $request->payer_document_type,
                        'number' => $cleanDocument
                    ]
                ],
                'external_reference' => $payment->external_reference,
                'notification_url' => route('payment.webhook'),
                'metadata' => [
                    'plan_id' => $plan->id,
                    'team_id' => $team->id,
                    'user_id' => Auth::id(),
                ]
            ];
            
            // Adicionar issuer_id se fornecido (obrigatório para alguns cartões)
            if ($request->filled('issuer') && $request->issuer !== '' && $request->issuer !== null) {
                $paymentData['issuer_id'] = (int)$request->issuer;
                Log::info('Issuer adicionado ao pagamento', ['issuer_id' => $paymentData['issuer_id']]);
            }
            
            // Log dos dados que serão enviados (dados sanitizados por segurança)
            Log::info('Dados do pagamento preparados para MP', [
                'transaction_amount' => $paymentData['transaction_amount'],
                'payment_method_id' => $paymentData['payment_method_id'],
                'installments' => $paymentData['installments'],
                'payer_document_type' => $paymentData['payer']['identification']['type'],
                'payer_document_length' => strlen($paymentData['payer']['identification']['number']),
                'has_issuer' => isset($paymentData['issuer_id']),
                'has_payer_email' => !empty($paymentData['payer']['email']),
                'team_id' => $team->id,
                'plan_id' => $plan->id
            ]);
            
            // Processa o pagamento no Mercado Pago usando credenciais do tenant 1
            $result = $this->subscriptionPaymentService->createSubscriptionPayment($paymentData, $team->id);
            
            if (!$result['success']) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Erro ao processar pagamento'
                ], 400);
            }
            
            $mpPayment = $result['data'];
            
            // Atualiza o pagamento com os dados do MP, preservando dados anteriores
            $payment->update([
                'mp_payment_id' => $mpPayment['id'],
                'status' => $mpPayment['status'],
                'mp_status' => $mpPayment['status'],
                'mp_status_detail' => $mpPayment['status_detail'] ?? null,
                'mp_payment_data' => array_merge(
                    $payment->mp_payment_data ?? [],
                    $mpPayment,
                    ['response_timestamp' => now()->toISOString()]
                )
            ]);
            
            Log::info('Pagamento atualizado com dados do MP', [
                'payment_id' => $payment->id,
                'mp_payment_id' => $mpPayment['id'],
                'status' => $mpPayment['status'],
                'team_id' => $team->id
            ]);
            
            // Se aprovado, atualiza a assinatura
            if ($mpPayment['status'] === 'approved') {
                $this->updateTeamSubscription($team, $plan, $payment);
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'payment_id' => $payment->id,
                'mp_payment_id' => $mpPayment['id'],
                'status' => $mpPayment['status'],
                'redirect_url' => route('payment.success', ['payment' => $payment->id])
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erro no pagamento com cartão', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'team_id' => $team->id ?? null,
                'plan_id' => $request->plan_id,
                'payment_method_id' => $request->payment_method_id,
                'installments' => $request->installments,
                'has_token' => !empty($request->token),
                'has_payer_data' => !empty($request->payer_email)
            ]);
            
            // Retornar mensagem específica se possível
            $message = 'Erro interno. Tente novamente.';
            if (str_contains($e->getMessage(), 'invalid parameter')) {
                $message = 'Dados do cartão ou documento inválidos. Verifique as informações.';
            } elseif (str_contains($e->getMessage(), 'token')) {
                $message = 'Token do cartão inválido. Recarregue a página e tente novamente.';
            }
            
            return response()->json([
                'success' => false,
                'message' => $message
            ], 500);
        }
    }
    
    /**
     * Processa o pagamento via PIX
     */
    public function processPixPayment(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'payer_email' => 'required|email',
            'payer_name' => 'required|string|max:255',
            'payer_document' => 'required|string|max:20'
        ]);
        
        // Validar CPF/CNPJ
        $document = preg_replace('/\D/', '', $request->payer_document);
        if (strlen($document) === 11) {
            // Validação básica de CPF
            if (!$this->isValidCPF($document)) {
                return response()->json([
                    'success' => false,
                    'message' => 'CPF inválido'
                ], 400);
            }
            $documentType = 'CPF';
        } elseif (strlen($document) === 14) {
            // Validação básica de CNPJ
            if (!$this->isValidCNPJ($document)) {
                return response()->json([
                    'success' => false,
                    'message' => 'CNPJ inválido'
                ], 400);
            }
            $documentType = 'CNPJ';
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Documento deve ser CPF (11 dígitos) ou CNPJ (14 dígitos)'
            ], 400);
        }
        
        try {
            DB::beginTransaction();
            
            $team = Auth::user()->currentTeam;
            $plan = SubscriptionPlan::findOrFail($request->plan_id);
            $amount = $this->calculateProportionalAmount($team->subscription, $plan);
            
            // Verificar se já existe PIX válido para esta equipe e plano
            $existingPix = $this->subscriptionPaymentService->getValidPixForTeam($team->id, $plan->id);
            
            if ($existingPix) {
                // Retornar PIX existente e válido
                DB::commit();
                
                return response()->json([
                    'success' => true,
                    'message' => 'PIX válido já existente',
                    'payment' => $existingPix->getPixData(),
                    'pix_data' => [
                        'qr_code' => $existingPix->qr_code,
                        'qr_code_base64' => $existingPix->qr_code_base64,
                        'expires_at' => $existingPix->expires_at?->toISOString()
                    ]
                ], 200);
            }
            
            // Cria o registro de pagamento
            $payment = $this->createPaymentRecord($team, $plan, $amount, 'pix', [
                'payer_email' => $request->payer_email, 
                'payer_name' => $request->payer_name, 
                'payer_document' => $request->payer_document,
                'payer_document_type' => $documentType
            ]);
            
            // Prepara os dados do pagamento PIX
            $paymentData = [
                'transaction_amount' => $amount,
                'description' => "Assinatura {$plan->name} - {$team->name}",
                'payment_method_id' => 'pix',
                'payer' => [
                    'email' => $request->payer_email,
                    'first_name' => explode(' ', $request->payer_name)[0],
                    'last_name' => implode(' ', array_slice(explode(' ', $request->payer_name), 1)),
                    'identification' => [
                        'type' => $documentType,
                        'number' => $document
                    ]
                ],
                'external_reference' => $payment->external_reference,
                'notification_url' => route('payment.webhook'),
                'date_of_expiration' => now()->addDay()->format('Y-m-d\TH:i:s.000-03:00')
            ];
            
            // Processa o pagamento PIX no Mercado Pago usando credenciais do tenant 1
            $mpResponse = $this->subscriptionPaymentService->createPixPayment($paymentData, $team->id);
            
            // Salva os dados do PIX no pagamento
            $this->subscriptionPaymentService->savePixData($payment, $mpResponse);
            
            DB::commit();
            
            Log::info('PIX criado e salvo com sucesso', [
                'payment_id' => $payment->id,
                'mp_payment_id' => $mpResponse['id'],
                'team_id' => $team->id,
                'plan_id' => $plan->id,
                'amount' => $amount
            ]);
            
            // Recarregar o payment para obter dados atualizados
            $payment->refresh();
            
            return response()->json([
                'success' => true,
                'message' => 'PIX gerado com sucesso',
                'payment' => $payment->getPixData(),
                'pix_data' => [
                    'qr_code' => $payment->qr_code,
                    'qr_code_base64' => $payment->qr_code_base64,
                    'expires_at' => $payment->expires_at?->toISOString()
                ]
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erro no pagamento PIX', [
                'error' => $e->getMessage(),
                'team_id' => $team->id ?? null,
                'plan_id' => $request->plan_id
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro interno. Tente novamente.'
            ], 500);
        }
    }
    
    /**
     * Página de sucesso do pagamento
     */
    public function success(Payment $payment)
    {
        $team = Auth::user()->currentTeam;
        
        if ($payment->team_id !== $team->id) {
            abort(403);
        }
        
        return Inertia::render('Subscription/PaymentSuccess', [
            'payment' => $payment
        ]);
    }
    
    /**
     * Verifica o status de um pagamento
     */
    public function checkPaymentStatus($paymentId)
    {
        try {
            $team = Auth::user()->currentTeam;
            
            // Buscar o pagamento no MP usando o serviço
            $result = $this->subscriptionPaymentService->getPayment($paymentId, $team->id);
            
            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pagamento não encontrado'
                ], 404);
            }
            
            $mpPayment = $result['data'];
            
            return response()->json([
                'success' => true,
                'status' => $mpPayment['status'],
                'status_detail' => $mpPayment['status_detail'] ?? null,
                'data' => $mpPayment
            ]);
            
        } catch (Exception $e) {
            Log::error('Erro ao verificar status do pagamento', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro interno'
            ], 500);
        }
    }

    /**
     * Verifica se existe PIX válido para a equipe e plano
     */
    public function checkExistingPix(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id'
        ]);

        $team = Auth::user()->currentTeam;
        $planId = $request->plan_id;

        // Buscar PIX válido existente
        $existingPix = $this->subscriptionPaymentService->getValidPixForTeam($team->id, $planId);

        if ($existingPix) {
            return response()->json([
                'success' => true,
                'has_valid_pix' => true,
                'payment' => $existingPix->getPixData(),
                'pix_data' => [
                    'qr_code' => $existingPix->qr_code,
                    'qr_code_base64' => $existingPix->qr_code_base64,
                    'expires_at' => $existingPix->expires_at?->toISOString()
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'has_valid_pix' => false
        ]);
    }

    /**
     * Página de erro do pagamento
     */
    public function error(Request $request)
    {
        $paymentId = $request->get('external_reference');
        $payment = null;
        
        if ($paymentId) {
            $payment = Payment::where('external_reference', $paymentId)
                ->where('team_id', Auth::user()->currentTeam->id)
                ->first();
        }
        
        return Inertia::render('Subscription/PaymentError', [
            'payment' => $payment
        ]);
    }
    
    /**
     * Cria um registro de pagamento
     */
    private function createPaymentRecord($team, $plan, $amount, $paymentMethod, $payerData)
    {
        // Dados base do pagamento
        $paymentRecord = [
            'team_id' => $team->id,
            'team_subscription_id' => $team->subscription?->id,
            'external_reference' => 'SUB_' . $team->id . '_' . time() . '_' . Str::random(8),
            'amount' => $amount,
            'currency' => 'BRL',
            'payment_method' => $paymentMethod,
            'status' => 'pending',
            'description' => "Assinatura {$plan->name} - {$team->name}",
            'payer_email' => $payerData['payer_email'],
            'payer_name' => $payerData['payer_name'],
            'payer_document' => $payerData['payer_document']
        ];
        
        // Adicionar o tipo de documento específico para PIX se fornecido
        if (isset($payerData['payer_document_type'])) {
            $paymentRecord['payer_document_type'] = $payerData['payer_document_type'];
        }
        
        // Adicionar dados específicos do método no mp_payment_data
        $paymentRecord['mp_payment_data'] = array_filter([
            'payment_method_id' => $payerData['payment_method_id'] ?? null,
            'installments' => $payerData['installments'] ?? null,
            'issuer' => $payerData['issuer'] ?? null,
            'created_from' => 'subscription_checkout',
            'request_timestamp' => now()->toISOString()
        ]);
        
        return Payment::create($paymentRecord);
    }
    
    /**
     * Calcula o valor proporcional para upgrade/downgrade
     */
    private function calculateProportionalAmount($currentSubscription, $newPlan)
    {
        // Por enquanto, retorna o valor cheio do plano
        // TODO: Implementar cálculo proporcional baseado no período restante
        return (float) $newPlan->price;
    }
    
    /**
     * Atualiza a assinatura da equipe
     */
    private function updateTeamSubscription($team, $plan, $payment)
    {
        $subscription = $team->subscription;
        
        if ($subscription) {
            $subscription->update([
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addMonth()
            ]);
        } else {
            TeamSubscription::create([
                'team_id' => $team->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addMonth()
            ]);
        }
        
        Log::info('Assinatura atualizada', [
            'team_id' => $team->id,
            'plan_id' => $plan->id,
            'payment_id' => $payment->id
        ]);
    }
    
    /**
     * Valida CPF usando algoritmo oficial
     */
    private function isValidCPF($cpf)
    {
        if (strlen($cpf) != 11) return false;
        if (preg_match('/^(\d)\1{10}$/', $cpf)) return false; // sequências como 11111111111
        
        for ($i = 9; $i < 11; $i++) {
            $sum = 0;
            for ($j = 0; $j < $i; $j++) {
                $sum += intval($cpf[$j]) * (($i + 1) - $j);
            }
            $remainder = $sum % 11;
            $digit = $remainder < 2 ? 0 : 11 - $remainder;
            if (intval($cpf[$i]) != $digit) return false;
        }
        
        return true;
    }
    
    /**
     * Valida CNPJ usando algoritmo oficial
     */
    private function isValidCNPJ($cnpj)
    {
        if (strlen($cnpj) != 14) return false;
        if (preg_match('/^(\d)\1{13}$/', $cnpj)) return false; // sequências como 11111111111111
        
        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        
        // Primeiro dígito verificador
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += intval($cnpj[$i]) * $weights1[$i];
        }
        $remainder = $sum % 11;
        $digit1 = $remainder < 2 ? 0 : 11 - $remainder;
        
        if (intval($cnpj[12]) != $digit1) return false;
        
        // Segundo dígito verificador
        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += intval($cnpj[$i]) * $weights2[$i];
        }
        $remainder = $sum % 11;
        $digit2 = $remainder < 2 ? 0 : 11 - $remainder;
        
        return intval($cnpj[13]) == $digit2;
    }
}