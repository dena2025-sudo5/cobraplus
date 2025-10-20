<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessMercadoPagoWebhook;
use App\Jobs\ReconcileExpiredWebhookPayment;
use App\Models\Payment;
use App\Models\TeamSubscription;
use App\Models\WebhookEvent;
use App\Services\PlanContext;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    protected $subscriptionPaymentService;
    
    public function __construct(SubscriptionPaymentService $subscriptionPaymentService)
    {
        $this->subscriptionPaymentService = $subscriptionPaymentService;
    }
    
    /**
     * Processa webhooks do Mercado Pago
     */
    public function handle(Request $request)
    {
        try {
            // Rate limiting específico para o IP
            $clientIp = $request->ip();
            $rateLimit = cache()->remember("webhook_rate_limit_{$clientIp}", 60, function() {
                return 0;
            });
            
            if ($rateLimit > 100) { // Máximo 100 webhooks por minuto por IP
                Log::warning('Rate limit atingido para webhook', [
                    'ip' => $clientIp,
                    'attempts' => $rateLimit
                ]);
                return response('Rate limit exceeded', 429);
            }
            
            cache()->put("webhook_rate_limit_{$clientIp}", $rateLimit + 1, 60);
            
            $allHeaders = $request->headers->all();
            $bodyContent = $request->getContent();
            
            audit_log('Webhook recebido do Mercado Pago', [
                'ip' => $clientIp,
                'user_agent' => $request->userAgent(),
                'headers' => array_keys($allHeaders),
                'body_size' => strlen($bodyContent)
            ]);
            
            // IDEMPOTÊNCIA: Verificar X-Request-Id antes de processar
            $xRequestId = $request->header('X-Request-Id') ?? $request->header('x-request-id');
            
            if (!$xRequestId) {
                // Extrair campos estáveis para key canônico
                $data = json_decode($bodyContent, true);
                $paymentId = $data['data']['id'] ?? $data['resource'] ?? 'unknown';
                $eventType = $data['type'] ?? $data['topic'] ?? 'payment';
                $eventAction = $data['action'] ?? 'unknown';
                
                // Key canônico baseado em campos estáveis
                $xRequestId = 'canonical_' . md5(implode('|', [
                    $paymentId,
                    $eventType,
                    $eventAction
                ]));
                
                Log::warning('Webhook sem X-Request-Id, gerando chave canônica', [
                    'canonical_id' => $xRequestId,
                    'payment_id' => $paymentId,
                    'event_type' => $eventType,
                    'event_action' => $eventAction
                ]);
            }
            
            // LOCK DISTRIBUÍDO: Evitar race condition (TTL 30s)
            $lock = \Illuminate\Support\Facades\Cache::lock("webhook:process:{$xRequestId}", 30);
            
            if (!$lock->get()) {
                Log::info('Webhook já sendo processado (lock ativo)', [
                    'x_request_id' => $xRequestId
                ]);
                return response('Already processing', 202);
            }
            
            // GARANTIR RELEASE DO LOCK: Usar try/finally
            try {
                // Verificar se já foi processado
                $existingEvent = WebhookEvent::where('x_request_id', $xRequestId)->first();
                
                if ($existingEvent) {
                    if ($existingEvent->isProcessed()) {
                        audit_log('Webhook já processado anteriormente', [
                            'x_request_id' => $xRequestId,
                            'processed_at' => $existingEvent->processed_at
                        ]);
                        return response('OK - Already processed', 200);
                    }
                    
                    if ($existingEvent->isProcessing()) {
                        audit_log('Webhook ainda sendo processado', [
                            'x_request_id' => $xRequestId,
                            'created_at' => $existingEvent->created_at
                        ]);
                        return response('Processing', 202);
                    }
                }
            
                // Validação tri-state do webhook (usando credenciais do tenant 1)
                $validationResult = $this->subscriptionPaymentService->validateWebhookTriState($allHeaders, $bodyContent);
                
                switch ($validationResult) {
                    case 'invalid':
                        Log::warning('Webhook inválido recebido', [
                            'ip' => $clientIp,
                            'user_agent' => $request->userAgent(),
                            'validation_result' => $validationResult
                        ]);
                        
                        // CORREÇÃO: Para webhooks inválidos mas de pagamento, tentar reconciliação
                        $data = $request->all();
                        $paymentId = null;
                        
                        // Detectar diferentes formatos de webhook de pagamento
                        if (isset($data['type']) && $data['type'] === 'payment' && isset($data['data']['id'])) {
                            $paymentId = $data['data']['id'];
                        } elseif (isset($data['topic']) && $data['topic'] === 'payment' && isset($data['resource'])) {
                            if (strpos($data['resource'], 'payment/') === 0) {
                                $paymentId = str_replace('payment/', '', $data['resource']);
                            } else {
                                $paymentId = $data['resource'];
                            }
                        }
                        
                        if ($paymentId) {
                            audit_log('Webhook inválido mas é pagamento - tentando reconciliação', [
                                'payment_id' => $paymentId,
                                'webhook_format' => isset($data['type']) ? 'standard' : 'alternative'
                            ]);
                            
                            // Despacha job de reconciliação para webhooks inválidos de pagamento
                            \App\Jobs\ReconcileExpiredWebhookPayment::dispatch($paymentId, $data)
                                ->onQueue('webhooks')
                                ->delay(now()->addSeconds(30)); // Delay para reconciliação de webhook inválido
                            
                            return response('Invalid webhook - reconciliation scheduled', 200);
                        }
                        
                        return response('Invalid webhook', 400);
                    
                    case 'expired_signature':
                        audit_log('Webhook com assinatura expirada mas válida - iniciando reconciliação', [
                            'ip' => $clientIp,
                            'user_agent' => $request->userAgent(),
                            'validation_result' => $validationResult
                        ]);
                        
                        $data = $request->all();
                        
                        // Verifica se é um evento de pagamento
                        if (!isset($data['type']) || $data['type'] !== 'payment') {
                            audit_log('Webhook expirado ignorado - não é evento de pagamento', ['type' => $data['type'] ?? 'unknown']);
                            return response('OK', 200);
                        }
                        
                        // Extrai o ID do pagamento
                        $paymentId = $data['data']['id'] ?? null;
                        
                        if (!$paymentId) {
                            Log::warning('Webhook expirado sem ID de pagamento');
                            return response('Missing payment ID', 400);
                        }
                        
                        // Despacha job de reconciliação para webhooks expirados
                        ReconcileExpiredWebhookPayment::dispatch($paymentId, $data)
                            ->onQueue('webhooks')
                            ->delay(now()->addSeconds(10)); // Delay maior para reconciliação
                        
                        audit_log('Webhook expirado despachado para reconciliação', [
                            'payment_id' => $paymentId
                        ]);
                        
                        return response('OK - Reconciliation dispatched', 200);
                    
                    case 'valid':
                        audit_log('Webhook válido recebido', [
                            'ip' => $clientIp,
                            'user_agent' => $request->userAgent(),
                            'validation_result' => $validationResult
                        ]);
                        break;
                    
                    default:
                        Log::error('Resultado de validação desconhecido', [
                            'validation_result' => $validationResult,
                            'ip' => $clientIp
                        ]);
                        return response('Unknown validation result', 500);
                }
            
                $data = $request->all();
                
                // Verifica se é um evento de pagamento (suportando diferentes formatos)
                $isPaymentEvent = false;
                $paymentId = null;
                
                if (isset($data['type']) && $data['type'] === 'payment') {
                    // Formato padrão: {"type": "payment", "data": {"id": "123"}}
                    $isPaymentEvent = true;
                    $paymentId = $data['data']['id'] ?? null;
                } elseif (isset($data['topic']) && $data['topic'] === 'payment') {
                    // Formato alternativo: {"topic": "payment", "resource": "payment/123"}
                    $isPaymentEvent = true;
                    if (isset($data['resource']) && strpos($data['resource'], 'payment/') === 0) {
                        $paymentId = str_replace('payment/', '', $data['resource']);
                    } else {
                        $paymentId = $data['resource'] ?? null;
                    }
                }
                
                if (!$isPaymentEvent) {
                    audit_log('Webhook ignorado - não é evento de pagamento', [
                        'type' => $data['type'] ?? null,
                        'topic' => $data['topic'] ?? null
                    ]);
                    return response('OK', 200);
                }
                
                if (!$paymentId) {
                    Log::warning('Webhook sem ID de pagamento', [
                        'data_keys' => array_keys($data)
                    ]);
                    return response('Missing payment ID', 400);
                }
            
                // Definir eventType antes de criar o webhook event
                $eventType = $data['type'] ?? $data['topic'] ?? 'payment';
            
                // IDEMPOTÊNCIA: Criar registro de webhook dentro do lock
                $webhookEvent = null;
                try {
                    $webhookEvent = WebhookEvent::create([
                        'x_request_id' => $xRequestId,
                        'payment_id' => $paymentId,
                        'event_type' => $eventType,
                        'status' => 'processing',
                        'payload' => $data,
                        'headers' => array_map(function($header) {
                            return is_array($header) ? implode(',', $header) : $header;
                        }, $allHeaders),
                    ]);
                    
                    audit_log('Webhook event registrado', [
                        'webhook_event_id' => $webhookEvent->id,
                        'x_request_id' => $xRequestId,
                        'payment_id' => $paymentId,
                    ]);
                } catch (\Illuminate\Database\QueryException $e) {
                    // Postgres: código 23505, MySQL: código 1062
                    if ($e->getCode() == '23505' || $e->getCode() == '1062' || 
                        str_contains($e->getMessage(), 'Unique violation') ||
                        str_contains($e->getMessage(), 'Duplicate entry')) {
                        
                        audit_log('Webhook event já existe (unique constraint), buscando registro', [
                            'x_request_id' => $xRequestId,
                            'error_code' => $e->getCode(),
                        ]);
                        
                        // Tentar buscar por x_request_id primeiro
                        $existingEvent = WebhookEvent::where('x_request_id', $xRequestId)->first();
                        
                        if ($existingEvent) {
                            if ($existingEvent->isProcessed()) {
                                audit_log('Webhook já processado anteriormente (via x_request_id)', [
                                    'x_request_id' => $xRequestId,
                                    'processed_at' => $existingEvent->processed_at
                                ]);
                                return response('OK - Already processed', 200);
                            }
                            
                            if ($existingEvent->isProcessing()) {
                                audit_log('Webhook ainda sendo processado (via x_request_id)', [
                                    'x_request_id' => $xRequestId,
                                    'created_at' => $existingEvent->created_at
                                ]);
                                return response('Processing', 202);
                            }
                        }
                        
                        // CRÍTICO: Se não encontrou por x_request_id, buscar por payment_id + event_type
                        $existingByPayment = WebhookEvent::where('payment_id', $paymentId)
                            ->where('event_type', $eventType)
                            ->first();
                        
                        if ($existingByPayment) {
                            Log::warning('Webhook duplicado detectado via payment_id/event_type', [
                                'existing_x_request_id' => $existingByPayment->x_request_id,
                                'current_x_request_id' => $xRequestId,
                                'payment_id' => $paymentId,
                                'event_type' => $eventType
                            ]);
                            
                            if ($existingByPayment->isProcessed()) {
                                audit_log('Webhook duplicado já foi processado anteriormente', [
                                    'processed_at' => $existingByPayment->processed_at
                                ]);
                                return response('OK - Already processed (duplicate)', 200);
                            }
                            
                            if ($existingByPayment->isProcessing()) {
                                audit_log('Webhook duplicado ainda está sendo processado', [
                                    'created_at' => $existingByPayment->created_at
                                ]);
                                return response('Processing (duplicate)', 202);
                            }
                        }
                        
                        // Se não encontrou nem por x_request_id nem por payment_id/event_type, relançar exceção
                        Log::error('Unique constraint violation mas evento não encontrado', [
                            'x_request_id' => $xRequestId,
                            'payment_id' => $paymentId,
                            'event_type' => $eventType,
                            'error' => $e->getMessage()
                        ]);
                        throw $e;
                    } else {
                        Log::warning('Erro ao criar webhook event (prosseguindo)', [
                            'error' => $e->getMessage(),
                            'error_code' => $e->getCode(),
                            'x_request_id' => $xRequestId,
                        ]);
                    }
                }
                
                // ESTRATÉGIA HÍBRIDA: Tenta ativação síncrona primeiro, fallback para job
                try {
                    $activationResult = $this->tryDirectActivation($paymentId);
                    
                    if ($activationResult['success']) {
                        audit_log('Webhook: Ativação síncrona bem-sucedida', [
                            'payment_id' => $paymentId,
                            'activation_time_ms' => $activationResult['time_ms']
                        ]);
                        
                        // IDEMPOTÊNCIA: Marcar como processado
                        if ($webhookEvent) {
                            $webhookEvent->markAsProcessed();
                        }
                        
                        return response('OK - Direct activation', 200);
                    }
                    
                    Log::warning('Webhook: Ativação síncrona falhou, despachando job', [
                        'payment_id' => $paymentId,
                        'reason' => $activationResult['reason']
                    ]);
                    
                } catch (\Exception $e) {
                    Log::warning('Webhook: Erro na ativação síncrona, usando fallback', [
                        'payment_id' => $paymentId,
                        'error' => $e->getMessage()
                    ]);
                }
                
                // FALLBACK: Despacha job se ativação direta falhou
                ProcessMercadoPagoWebhook::dispatch($data, $allHeaders, $webhookEvent ? $webhookEvent->id : null)
                    ->onQueue('webhooks')
                    ->delay(now()->addSeconds(5));
                
                audit_log('Webhook: Job despachado como fallback', [
                    'payment_id' => $paymentId,
                    'webhook_event_id' => $webhookEvent ? $webhookEvent->id : null
                ]);
                
                return response('OK - Job dispatched', 200);
            
            } finally {
                // GARANTIR RELEASE: Liberar lock em todos os casos
                $lock->release();
            }
            
        } catch (\Exception $e) {
            Log::error('Erro no processamento do webhook', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // IDEMPOTÊNCIA: Marcar como falho em caso de erro
            if (isset($webhookEvent) && $webhookEvent) {
                try {
                    $webhookEvent->markAsFailed();
                } catch (\Exception $markException) {
                    Log::warning('Erro ao marcar webhook como falho', [
                        'error' => $markException->getMessage()
                    ]);
                }
            }
            
            return response('Internal error', 500);
        }
    }
    
    /**
     * Tenta ativação direta e rápida no webhook (estratégia híbrida)
     */
    private function tryDirectActivation(string $paymentId): array
    {
        $startTime = microtime(true);
        
        try {
            // Timeout de 8 segundos para não atrasar o webhook
            $payment = Payment::where('mp_payment_id', $paymentId)->first();
            
            if (!$payment) {
                return [
                    'success' => false,
                    'reason' => 'payment_not_found_locally',
                    'time_ms' => round((microtime(true) - $startTime) * 1000, 2)
                ];
            }
            
            // Busca status atual no MP (com timeout curto)
            $response = $this->subscriptionPaymentService->getPayment($paymentId, $payment->team_id);
            
            if (!$response['success']) {
                return [
                    'success' => false,
                    'reason' => 'mp_api_error: ' . $response['message'],
                    'time_ms' => round((microtime(true) - $startTime) * 1000, 2)
                ];
            }
            
            $mpPayment = $response['data'];
            $newStatus = $mpPayment['status'];
            $oldStatus = $payment->status;
            
            // Se não mudou ou não foi aprovado, não precisa ativar
            if ($newStatus !== 'approved' || $oldStatus === 'approved') {
                return [
                    'success' => false,
                    'reason' => "no_activation_needed: {$oldStatus} -> {$newStatus}",
                    'time_ms' => round((microtime(true) - $startTime) * 1000, 2)
                ];
            }
            
            // ATIVAÇÃO DIRETA - sem job
            DB::beginTransaction();
            
            $payment->update([
                'status' => $newStatus,
                'mp_status' => $newStatus,
                'mp_status_detail' => $mpPayment['status_detail'] ?? null,
                'mp_payment_data' => $mpPayment,
                'processed_at' => now()
            ]);
            
            // Ativar assinatura
            $this->activateSubscriptionDirectly($payment, $mpPayment);
            
            DB::commit();
            
            return [
                'success' => true,
                'reason' => 'direct_activation_completed',
                'time_ms' => round((microtime(true) - $startTime) * 1000, 2)
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'reason' => 'exception: ' . $e->getMessage(),
                'time_ms' => round((microtime(true) - $startTime) * 1000, 2)
            ];
        }
    }
    
    /**
     * Ativação direta da assinatura (versão síncrona)
     */
    private function activateSubscriptionDirectly(Payment $payment, array $mpPayment): void
    {
        if (!$payment->team_subscription_id) {
            Log::warning('Webhook: Pagamento sem assinatura associada', [
                'payment_id' => $payment->id
            ]);
            return;
        }

        $teamSubscription = TeamSubscription::find($payment->team_subscription_id);
        if (!$teamSubscription) {
            Log::warning('Webhook: Assinatura não encontrada', [
                'team_subscription_id' => $payment->team_subscription_id
            ]);
            return;
        }

        $oldStatus = $teamSubscription->status;
        $isTrial = $oldStatus === 'trial';
        
        // CONVERSÃO TRIAL→PAGO: Extrair plan_id dos metadata do pagamento MP
        $paidPlanId = null;
        if (isset($mpPayment['metadata']['plan_id'])) {
            $paidPlanId = (int) $mpPayment['metadata']['plan_id'];
        }
        
        // Fallback: Descobrir plano pago através da description
        if (!$paidPlanId) {
            $paidPlanId = $this->extractPlanIdFromDescription($payment->description);
        }
        
        // Fallback final: Mantém o plano atual
        if (!$paidPlanId) {
            $paidPlanId = $teamSubscription->plan_id;
        }

        // Buscar duração do plano
        $paidPlan = \App\Models\SubscriptionPlan::find($paidPlanId);
        $durationDays = $paidPlan ? $paidPlan->duration_days : 30;
        
        // Ativar assinatura
        $teamSubscription->update([
            'status' => 'active',
            'plan_id' => $paidPlanId,
            'starts_at' => now(),
            'ends_at' => now()->addDays($durationDays),
            'payment_data' => $mpPayment,
        ]);

        // LIMPEZA DE CACHE: Limpar cache do plano após conversão
        $planContext = app(PlanContext::class);
        $planContext->clearPlanCache($teamSubscription->team);

        Log::info('Webhook: Assinatura ativada diretamente', [
            'team_subscription_id' => $teamSubscription->id,
            'team_id' => $teamSubscription->team_id,
            'old_status' => $oldStatus,
            'new_status' => 'active',
            'is_trial_conversion' => $isTrial,
            'plan_id' => $teamSubscription->plan_id,
            'duration_days' => $durationDays,
            'starts_at' => $teamSubscription->starts_at,
            'ends_at' => $teamSubscription->ends_at,
            'metadata_plan_id' => $mpPayment['metadata']['plan_id'] ?? 'not_found',
            'cache_cleared' => true,
        ]);
    }
    
    /**
     * Extrai ID do plano da description
     */
    private function extractPlanIdFromDescription(string $description): ?int
    {
        if (preg_match('/Plano (\d+)/', $description, $matches)) {
            return (int)$matches[1];
        }
        return null;
    }
    
    /**
     * Processa a atualização do status do pagamento
     */
    private function processPaymentUpdate(Payment $payment, array $mpPayment)
    {
        try {
            DB::beginTransaction();
            
            $oldStatus = $payment->status;
            $newStatus = $mpPayment['status'];
            
            Log::info('Processando atualização de pagamento', [
                'payment_id' => $payment->id,
                'mp_payment_id' => $mpPayment['id'],
                'old_status' => $oldStatus,
                'new_status' => $newStatus
            ]);
            
            // Atualiza o status do pagamento
            $payment->updateStatus(
                $newStatus,
                $mpPayment['status_detail'] ?? null,
                $mpPayment
            );
            
            // Se o pagamento foi aprovado e ainda não foi processado
            if ($newStatus === 'approved' && $oldStatus !== 'approved') {
                $this->handleApprovedPayment($payment, $mpPayment);
            }
            
            // Se o pagamento foi rejeitado ou cancelado
            elseif (in_array($newStatus, ['rejected', 'cancelled']) && !in_array($oldStatus, ['rejected', 'cancelled'])) {
                $this->handleRejectedPayment($payment, $mpPayment);
            }
            
            // Se o pagamento foi estornado
            elseif ($newStatus === 'refunded' && $oldStatus !== 'refunded') {
                $this->handleRefundedPayment($payment, $mpPayment);
            }
            
            DB::commit();
            
            Log::info('Pagamento atualizado com sucesso', [
                'payment_id' => $payment->id,
                'status' => $newStatus
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Erro ao processar atualização de pagamento', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Processa pagamento aprovado
     */
    private function handleApprovedPayment(Payment $payment, array $mpPayment)
    {
        Log::info('Processando pagamento aprovado', ['payment_id' => $payment->id]);
        
        $team = $payment->team;
        
        if (!$team) {
            Log::error('Team não encontrada para pagamento', ['payment_id' => $payment->id]);
            return;
        }
        
        // Busca o plano baseado na descrição ou outros dados
        $planId = $this->extractPlanIdFromPayment($payment, $mpPayment);
        
        if (!$planId) {
            Log::error('Não foi possível determinar o plano do pagamento', ['payment_id' => $payment->id]);
            return;
        }
        
        // Atualiza ou cria a assinatura
        $subscription = $team->subscription;
        
        if ($subscription) {
            $subscription->update([
                'subscription_plan_id' => $planId,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addMonth(),
                'last_payment_at' => now()
            ]);
        } else {
            TeamSubscription::create([
                'team_id' => $team->id,
                'subscription_plan_id' => $planId,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addMonth(),
                'last_payment_at' => now()
            ]);
        }
        
        // Atualiza o payment com a subscription
        if (!$payment->team_subscription_id) {
            $payment->update([
                'team_subscription_id' => $team->subscription->id
            ]);
        }
        
        Log::info('Assinatura ativada via webhook', [
            'team_id' => $team->id,
            'plan_id' => $planId,
            'payment_id' => $payment->id
        ]);
    }
    
    /**
     * Processa pagamento rejeitado
     */
    private function handleRejectedPayment(Payment $payment, array $mpPayment)
    {
        Log::info('Processando pagamento rejeitado', ['payment_id' => $payment->id]);
        
        $failureReason = $this->getFailureReason($mpPayment);
        
        $payment->update([
            'failure_reason' => $failureReason
        ]);
        
        // TODO: Enviar notificação para o usuário sobre a falha no pagamento
    }
    
    /**
     * Processa pagamento estornado
     */
    private function handleRefundedPayment(Payment $payment, array $mpPayment)
    {
        Log::info('Processando pagamento estornado', ['payment_id' => $payment->id]);
        
        // Se havia uma assinatura ativa, suspende
        if ($payment->teamSubscription) {
            $payment->teamSubscription->update([
                'status' => 'suspended'
            ]);
        }
        
        // TODO: Enviar notificação para o usuário sobre o estorno
    }
    
    /**
     * Extrai o ID do plano do pagamento
     */
    private function extractPlanIdFromPayment(Payment $payment, array $mpPayment): ?int
    {
        // Tenta extrair do external_reference
        if (preg_match('/SUB_(\d+)_/', $payment->external_reference, $matches)) {
            $teamId = $matches[1];
            
            // Busca o plano baseado no valor do pagamento
            $amount = $mpPayment['transaction_amount'] ?? $payment->amount;
            
            $plan = \App\Models\SubscriptionPlan::where('price', $amount)->first();
            
            if ($plan) {
                return $plan->id;
            }
        }
        
        // Fallback: busca pelo valor mais próximo
        $amount = $mpPayment['transaction_amount'] ?? $payment->amount;
        $plan = \App\Models\SubscriptionPlan::orderByRaw('ABS(price - ?)', [$amount])->first();
        
        return $plan?->id;
    }
    
    /**
     * Obtém a razão da falha do pagamento
     */
    private function getFailureReason(array $mpPayment): string
    {
        $statusDetail = $mpPayment['status_detail'] ?? '';
        
        return match($statusDetail) {
            'cc_rejected_insufficient_amount' => 'Saldo insuficiente no cartão',
            'cc_rejected_bad_filled_card_number' => 'Número do cartão inválido',
            'cc_rejected_bad_filled_date' => 'Data de vencimento inválida',
            'cc_rejected_bad_filled_security_code' => 'Código de segurança inválido',
            'cc_rejected_bad_filled_other' => 'Dados do cartão inválidos',
            'cc_rejected_blacklist' => 'Cartão bloqueado',
            'cc_rejected_call_for_authorize' => 'Pagamento rejeitado - entre em contato com o banco',
            'cc_rejected_card_disabled' => 'Cartão desabilitado',
            'cc_rejected_duplicated_payment' => 'Pagamento duplicado',
            'cc_rejected_high_risk' => 'Pagamento rejeitado por segurança',
            'cc_rejected_max_attempts' => 'Muitas tentativas - tente novamente mais tarde',
            default => $statusDetail ?: 'Pagamento rejeitado'
        };
    }
}