<?php

namespace App\Http\Controllers;

use App\Models\FinancialTransaction;
use App\Models\Customer;
use App\Models\Team;
use App\Services\Financial\AutomaticReminderService;
// ✅ LIMPO - Nova Arquitetura 10/10 - Sem imports da arquitetura antiga
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Controller para funcionalidades WhatsApp do módulo financeiro
 * 
 * 🚧 TEMPORARIAMENTE DESABILITADO - Aguardando implementação completa na nova arquitetura 10/10
 * 
 * Funcionalidades que serão reimplementadas:
 * - Envio de mensagens de texto personalizadas
 * - Envio de PDFs de cobrança
 * - Envio de imagens promocionais
 * - Lembretes automáticos baseados em status
 */
class FinancialWhatsAppController extends Controller
{
    /**
     * 📱 ENVIO MANUAL DE MENSAGEM DE TEXTO VIA WHATSAPP
     * 
     * ✅ IMPLEMENTADO - Nova Arquitetura 10/10
     */
    public function sendMessage(Request $request, FinancialTransaction $financialTransaction)
    {
        try {
            // Validar dados de entrada
            $request->validate([
                'message' => 'required|string|max:1000',
                'phone' => 'nullable|string|max:20'
            ]);

            $user = Auth::user();
            if (!$user || !$user->currentTeam) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuário ou equipe não encontrados'
                ], 401);
            }

            // Verificar se a transação pertence à equipe do usuário
            if ($financialTransaction->team_id !== $user->currentTeam->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acesso negado'
                ], 403);
            }

            // Obter número do telefone (do request ou do cliente)
            $phone = $request->phone ?? $financialTransaction->customer->phone;
            
            if (empty($phone)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Número de telefone não informado'
                ], 400);
            }

            // 🚀 Nova Arquitetura 10/10 - WhatsAppManager
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $user->currentTeam
            ]);

            // Verificar conexão WhatsApp
            $statusResult = $whatsAppManager->getConnectionStatus();
            $status = $statusResult['state'] ?? $statusResult['status'] ?? 'unknown';
            
            // Verificar se a instância existe
            if (isset($statusResult['error']) && strpos($statusResult['error'], 'does not exist') !== false) {
                return response()->json([
                    'success' => false,
                    'message' => 'Instância WhatsApp não configurada. Acesse Admin > WhatsApp para configurar primeiro.',
                    'action_required' => 'configure_whatsapp',
                    'redirect_url' => '/admin/whatsapp',
                    'architecture_version' => '10/10'
                ], 400);
            }
            
            if (!$statusResult['connected'] || ($status !== 'open' && $status !== 'connected')) {
                return response()->json([
                    'success' => false,
                    'message' => 'WhatsApp não está conectado. Conecte primeiro para enviar mensagens.',
                    'action_required' => 'connect_whatsapp',
                    'redirect_url' => '/admin/whatsapp',
                    'architecture_version' => '10/10'
                ], 400);
            }

            // Processar template da mensagem
            $message = $this->processMessageTemplate($request->message, $financialTransaction);

            // ✅ CRITICAL: Check quota BEFORE sending (enforced by Architect)
            $quotaService = app(\App\Services\PlanQuotaService::class);
            $quotaCheck = $quotaService->checkAndIncrement($user->currentTeam, 'whatsapp', 1);
            
            if (!$quotaCheck['success']) {
                Log::warning('Quota WhatsApp excedida ao tentar enviar mensagem', [
                    'user_id' => $user->id,
                    'team_id' => $user->currentTeam->id,
                    'transaction_id' => $financialTransaction->id,
                    'error' => $quotaCheck['error'],
                    'architecture_version' => '10/10'
                ]);
                
                return response()->json([
                    'success' => false,
                    'error' => $quotaCheck['error'],
                    'message' => $quotaCheck['message'] ?? 'Limite de mensagens WhatsApp excedido',
                    'architecture_version' => '10/10'
                ], 429);
            }

            // Agora sim, enviar mensagem (quota já foi consumida)
            $result = $whatsAppManager->sendTextMessage($phone, $message);

            if ($result['success']) {
                Log::info('Mensagem financeira enviada com sucesso', [
                    'user_id' => $user->id,
                    'team_id' => $user->currentTeam->id,
                    'transaction_id' => $financialTransaction->id,
                    'customer_id' => $financialTransaction->customer_id,
                    'phone' => $this->maskPhoneNumber($phone),
                    'quota_remaining' => $quotaCheck['remaining'] ?? null,
                    'architecture_version' => '10/10'
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Mensagem enviada com sucesso!',
                    'quota_remaining' => $quotaCheck['remaining'] ?? null,
                    'architecture_version' => '10/10'
                ]);
            } else {
                // ⚠️ Mensagem falhou após quota já consumida - aceitar cobrança (mais seguro)
                Log::warning('Falha ao enviar mensagem financeira (quota já consumida)', [
                    'user_id' => $user->id,
                    'team_id' => $user->currentTeam->id,
                    'transaction_id' => $financialTransaction->id,
                    'error' => $result['message'] ?? 'Erro desconhecido',
                    'note' => 'Quota consumida mas envio falhou - aceitar cobrança',
                    'architecture_version' => '10/10'
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Erro ao enviar mensagem',
                    'architecture_version' => '10/10'
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Erro crítico ao enviar mensagem financeira', [
                'user_id' => auth()->id(),
                'team_id' => auth()->user()->currentTeam?->id,
                'transaction_id' => $financialTransaction->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'architecture_version' => '10/10'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro interno do servidor',
                'architecture_version' => '10/10'
            ], 500);
        }
    }

    /**
     * 📄 ENVIO MANUAL DE PDF VIA WHATSAPP
     * 
     * ✅ IMPLEMENTADO - Nova Arquitetura 10/10
     */
    public function sendPDF(Request $request, FinancialTransaction $financialTransaction)
    {
        try {
            $user = Auth::user();
            if (!$user || !$user->currentTeam) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuário ou equipe não encontrados'
                ], 401);
            }

            if ($financialTransaction->team_id !== $user->currentTeam->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acesso negado'
                ], 403);
            }

            $phone = $request->phone ?? $financialTransaction->customer->phone;
            
            if (empty($phone)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Número de telefone não informado'
                ], 400);
            }

            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $user->currentTeam
            ]);

            $statusResult = $whatsAppManager->getConnectionStatus();
            $status = $statusResult['state'] ?? $statusResult['status'] ?? 'unknown';
            
            if (isset($statusResult['error']) && strpos($statusResult['error'], 'does not exist') !== false) {
                return response()->json([
                    'success' => false,
                    'message' => 'Instância WhatsApp não configurada',
                    'action_required' => 'configure_whatsapp',
                    'redirect_url' => '/admin/whatsapp'
                ], 400);
            }
            
            if (!$statusResult['connected'] || ($status !== 'open' && $status !== 'connected')) {
                return response()->json([
                    'success' => false,
                    'message' => 'WhatsApp não está conectado',
                    'action_required' => 'connect_whatsapp',
                    'redirect_url' => '/admin/whatsapp'
                ], 400);
            }

            $quotaService = app(\App\Services\PlanQuotaService::class);
            $quotaCheck = $quotaService->checkAndIncrement($user->currentTeam, 'whatsapp', 1);
            
            if (!$quotaCheck['success']) {
                security_log('Quota WhatsApp excedida ao tentar enviar PDF', [
                    'user_id' => $user->id,
                    'team_id' => $user->currentTeam->id,
                    'transaction_id' => $financialTransaction->id,
                    'error' => $quotaCheck['error']
                ], 'warning');
                
                return response()->json([
                    'success' => false,
                    'error' => $quotaCheck['error'],
                    'message' => $quotaCheck['message'] ?? 'Limite de mensagens WhatsApp excedido'
                ], 429);
            }

            $pdfPath = $this->generateTransactionPDF($financialTransaction);
            
            if (!$pdfPath) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao gerar PDF'
                ], 500);
            }

            $caption = "Cobrança #{$financialTransaction->id} - {$financialTransaction->customer->name}";
            $result = $whatsAppManager->sendDocument($phone, $pdfPath, $caption);

            Storage::delete($pdfPath);

            if ($result['success']) {
                audit_log('PDF de cobrança enviado via WhatsApp', [
                    'user_id' => $user->id,
                    'team_id' => $user->currentTeam->id,
                    'transaction_id' => $financialTransaction->id,
                    'phone' => $phone,
                    'customer_id' => $financialTransaction->customer_id
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'PDF enviado com sucesso via WhatsApp!',
                    'data' => $result
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Erro ao enviar PDF via WhatsApp'
            ], 500);

        } catch (\Exception $e) {
            Log::error('Erro ao enviar PDF via WhatsApp', [
                'error' => $e->getMessage(),
                'transaction_id' => $financialTransaction->id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro interno ao enviar PDF'
            ], 500);
        }
    }

    /**
     * 🖼️ ENVIO MANUAL DE IMAGEM VIA WHATSAPP
     * 
     * ✅ IMPLEMENTADO - Nova Arquitetura 10/10
     */
    public function sendImage(Request $request, FinancialTransaction $financialTransaction)
    {
        try {
            $request->validate([
                'image' => 'required|image|max:5120',
                'caption' => 'nullable|string|max:500',
                'phone' => 'nullable|string|max:20'
            ]);

            $user = Auth::user();
            if (!$user || !$user->currentTeam) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuário ou equipe não encontrados'
                ], 401);
            }

            if ($financialTransaction->team_id !== $user->currentTeam->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acesso negado'
                ], 403);
            }

            $phone = $request->phone ?? $financialTransaction->customer->phone;
            
            if (empty($phone)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Número de telefone não informado'
                ], 400);
            }

            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $user->currentTeam
            ]);

            $statusResult = $whatsAppManager->getConnectionStatus();
            $status = $statusResult['state'] ?? $statusResult['status'] ?? 'unknown';
            
            if (isset($statusResult['error']) && strpos($statusResult['error'], 'does not exist') !== false) {
                return response()->json([
                    'success' => false,
                    'message' => 'Instância WhatsApp não configurada',
                    'action_required' => 'configure_whatsapp',
                    'redirect_url' => '/admin/whatsapp'
                ], 400);
            }
            
            if (!$statusResult['connected'] || ($status !== 'open' && $status !== 'connected')) {
                return response()->json([
                    'success' => false,
                    'message' => 'WhatsApp não está conectado',
                    'action_required' => 'connect_whatsapp',
                    'redirect_url' => '/admin/whatsapp'
                ], 400);
            }

            $quotaService = app(\App\Services\PlanQuotaService::class);
            $quotaCheck = $quotaService->checkAndIncrement($user->currentTeam, 'whatsapp', 1);
            
            if (!$quotaCheck['success']) {
                security_log('Quota WhatsApp excedida ao tentar enviar imagem', [
                    'user_id' => $user->id,
                    'team_id' => $user->currentTeam->id,
                    'transaction_id' => $financialTransaction->id,
                    'error' => $quotaCheck['error']
                ], 'warning');
                
                return response()->json([
                    'success' => false,
                    'error' => $quotaCheck['error'],
                    'message' => $quotaCheck['message'] ?? 'Limite de mensagens WhatsApp excedido'
                ], 429);
            }

            $imagePath = $request->file('image')->store('temp/whatsapp_images', 'local');
            $fullPath = storage_path('app/' . $imagePath);
            
            $caption = $request->caption ?? "Cobrança #{$financialTransaction->id} - {$financialTransaction->customer->name}";
            $result = $whatsAppManager->sendImage($phone, $fullPath, $caption);

            Storage::delete($imagePath);

            if ($result['success']) {
                audit_log('Imagem enviada via WhatsApp', [
                    'user_id' => $user->id,
                    'team_id' => $user->currentTeam->id,
                    'transaction_id' => $financialTransaction->id,
                    'phone' => $phone,
                    'customer_id' => $financialTransaction->customer_id
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Imagem enviada com sucesso via WhatsApp!',
                    'data' => $result
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Erro ao enviar imagem via WhatsApp'
            ], 500);

        } catch (\Exception $e) {
            Log::error('Erro ao enviar imagem via WhatsApp', [
                'error' => $e->getMessage(),
                'transaction_id' => $financialTransaction->id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro interno ao enviar imagem'
            ], 500);
        }
    }

    /**
     * 🤖 ENVIO AUTOMÁTICO DE MENSAGENS BASEADO NO STATUS
     * 
     * ✅ REFATORADO - Nova Arquitetura 10/10 com Service Layer
     */
    public function sendAutomaticReminders()
    {
        try {
            $user = Auth::user();
            if (!$user || !$user->currentTeam) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuário ou equipe não encontrados'
                ], 401);
            }

            $reminderService = app(AutomaticReminderService::class);
            $result = $reminderService->executarParaEquipe($user->currentTeam);

            if (!$result['success']) {
                $statusCode = isset($result['action_required']) ? 400 : 500;
                return response()->json(array_merge($result, [
                    'architecture_version' => '10/10'
                ]), $statusCode);
            }

            return response()->json(array_merge($result, [
                'architecture_version' => '10/10'
            ]));

        } catch (\Exception $e) {
            Log::error('Erro crítico ao processar lembretes automáticos', [
                'user_id' => auth()->id(),
                'team_id' => auth()->user()->currentTeam?->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'architecture_version' => '10/10'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro interno do servidor',
                'architecture_version' => '10/10'
            ], 500);
        }
    }

    /**
     * 📝 OBTER TEMPLATES DE MENSAGEM PREDEFINIDOS
     * 
     * ✅ FUNCIONA - Não depende de WhatsApp
     */
    public function getMessageTemplates()
    {
        $templates = [
            'cobranca_vencimento' => [
                'title' => 'Cobrança - Vencimento Hoje',
                'message' => 'Olá {nome}! Sua cobrança de {valor} vence hoje ({vencimento}). Por favor, efetue o pagamento para evitar juros.'
            ],
            'cobranca_vencida' => [
                'title' => 'Cobrança - Em Atraso',
                'message' => 'Olá {nome}! Sua cobrança de {valor} está em atraso desde {vencimento}. Regularize sua situação o quanto antes.'
            ],
            'lembrete_3_dias' => [
                'title' => 'Lembrete - 3 Dias Antes',
                'message' => 'Olá {nome}! Lembramos que sua cobrança de {valor} vence em 3 dias ({vencimento}). Antecipe seu pagamento!'
            ],
            'confirmacao_pagamento' => [
                'title' => 'Confirmação de Pagamento',
                'message' => 'Olá {nome}! Confirmamos o recebimento do seu pagamento de {valor}. Obrigado!'
            ]
        ];

        return response()->json([
            'success' => true,
            'templates' => $templates,
            'architecture_version' => '10/10'
        ]);
    }

    /**
     * 🔧 PERSONALIZAR MENSAGEM COM VARIÁVEIS
     * 
     * ✅ FUNCIONA - Método auxiliar que não depende de WhatsApp
     */
    private function personalizeMessage(string $template, FinancialTransaction $transaction, Customer $customer): string
    {
        $dueDate = $transaction->due_date ? \Carbon\Carbon::parse($transaction->due_date) : now();
        $variables = [
            '{nome}' => $customer->name,
            '{valor}' => 'R$ ' . number_format($transaction->amount, 2, ',', '.'),
            '{vencimento}' => $dueDate->format('d/m/Y'),
            '{produto}' => $transaction->product->name ?? 'Serviço',
            '{empresa}' => \App\Models\SystemConfiguration::getForTeam($customer->team_id, 'company_name', 'CobraPLus'),
            '{telefone}' => $customer->phone,
            '{dias_atraso}' => (int) max(0, now()->diffInDays($dueDate, false))
        ];

        return str_replace(array_keys($variables), array_values($variables), $template);
    }

    /**
     * 📝 Processa template da mensagem substituindo variáveis
     */
    private function processMessageTemplate(string $template, FinancialTransaction $transaction): string
    {
        $variables = [
            '{customer_name}' => $transaction->customer->name ?? 'Cliente',
            '{nome}' => $transaction->customer->name ?? 'Cliente',
            '{amount}' => 'R$ ' . number_format($transaction->amount, 2, ',', '.'),
            '{valor}' => 'R$ ' . number_format($transaction->amount, 2, ',', '.'),
            '{due_date}' => \Carbon\Carbon::parse($transaction->due_date)->format('d/m/Y'),
            '{vencimento}' => \Carbon\Carbon::parse($transaction->due_date)->format('d/m/Y'),
            '{days_overdue}' => (int) max(0, \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($transaction->due_date), false)),
            '{description}' => $transaction->description ?? 'Cobrança',
            '{descricao}' => $transaction->description ?? 'Cobrança',
            '{customer_phone}' => $transaction->customer->phone ?? 'Não informado',
            '{customer_email}' => $transaction->customer->email ?? 'Não informado',
            '{data_transacao}' => \Carbon\Carbon::parse($transaction->created_at)->format('d/m/Y'),
            '{empresa}' => \App\Models\SystemConfiguration::getForTeam($transaction->team_id, 'company_name', 'Nossa Empresa')
        ];
        
        return str_replace(array_keys($variables), array_values($variables), $template);
    }

    /**
     * 🔒 Mascara número de telefone para logs
     */
    private function maskPhoneNumber(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return $phone;
        }
        
        return substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 4) . substr($phone, -2);
    }

    /**
     * 📋 Obter mensagem automática baseada no tipo
     */
    private function getAutomaticMessage(string $type, FinancialTransaction $transaction): string
    {
        $templates = [
            'cobranca_vencimento' => 'Olá {nome}! Sua cobrança de {valor} vence hoje ({vencimento}). Por favor, efetue o pagamento para evitar juros.',
            'cobranca_vencida' => 'Olá {nome}! Sua cobrança de {valor} está em atraso desde {vencimento}. Regularize sua situação o quanto antes.',
            'lembrete_3_dias' => 'Olá {nome}! Lembramos que sua cobrança de {valor} vence em 3 dias ({vencimento}). Antecipe seu pagamento!',
            'confirmacao_pagamento' => 'Olá {nome}! Confirmamos o recebimento do seu pagamento de {valor}. Obrigado!' // FALLBACK - Template editável vem das NotificationRules
        ];

        // ✅ BUSCAR TEMPLATE EDITÁVEL DAS NOTIFICATIONRULES PRIMEIRO
        $templateCategory = null;
        $triggerType = null;
        
        // Mapear tipos para categorias e triggers das NotificationRules
        switch ($type) {
            case 'confirmacao_pagamento':
                $templateCategory = 'confirmacao';
                break;
            case 'cobranca_vencimento':
                $templateCategory = 'cobranca';
                $triggerType = 'on_due';
                break;
            case 'cobranca_vencida':
                $templateCategory = 'cobranca';
                $triggerType = 'after_due';
                break;
            case 'lembrete_3_dias':
                $templateCategory = 'cobranca';
                $triggerType = 'before_due';
                break;
        }
        
        // Buscar regra editável correspondente
        if ($templateCategory) {
            $query = \App\Models\NotificationRule::where('team_id', $transaction->team_id)
                ->where('template_category', $templateCategory)
                ->where('is_active', true);
                
            if ($triggerType) {
                $query->where('trigger_type', $triggerType);
            }
            
            $rule = $query->first();
            
            if ($rule) {
                // Usar template editável das NotificationRules
                return $rule->replaceVariables($transaction->customer, $transaction);
            }
        }
        
        $template = $templates[$type] ?? 'Olá {nome}! Temos uma mensagem sobre sua cobrança de {valor}.';
        
        return $this->processMessageTemplate($template, $transaction);
    }

    /**
     * 📄 Gera PDF da transação financeira
     */
    private function generateTransactionPDF(FinancialTransaction $transaction): ?string
    {
        try {
            $pdf = \PDF::loadView('pdfs.financial_transaction', [
                'transaction' => $transaction,
                'customer' => $transaction->customer,
                'team' => $transaction->team
            ]);

            $filename = 'temp/pdfs/cobranca_' . $transaction->id . '_' . time() . '.pdf';
            $fullPath = storage_path('app/' . $filename);
            
            if (!file_exists(dirname($fullPath))) {
                mkdir(dirname($fullPath), 0755, true);
            }

            $pdf->save($fullPath);
            
            operation_log('PDF de cobrança gerado', [
                'transaction_id' => $transaction->id,
                'file_path' => $filename
            ]);

            return $fullPath;

        } catch (\Exception $e) {
            Log::error('Erro ao gerar PDF de transação', [
                'error' => $e->getMessage(),
                'transaction_id' => $transaction->id
            ]);
            
            return null;
        }
    }

    /**
     * 🚧 Resposta padrão para funcionalidades não implementadas
     */
    private function featureNotImplemented(string $feature): \Illuminate\Http\JsonResponse
    {
        operation_log("Tentativa de uso de funcionalidade não implementada: {$feature}", [
            'user_id' => auth()->id(),
            'team_id' => auth()->user()->currentTeam?->id
        ]);

        return response()->json([
            'success' => false,
            'message' => "Funcionalidade de {$feature} será implementada na próxima versão da nova arquitetura.",
            'architecture_version' => '10/10',
            'status' => 'feature_pending',
            'estimated_implementation' => 'Próxima versão (2-3 semanas)',
            'alternative' => 'Use a página /admin/whatsapp para envio manual de mensagens de texto.'
        ], 501);
    }
}
