<?php

namespace App\Services\Financial;

use App\Models\FinancialTransaction;
use App\Models\NotificationRule;
use App\Models\SystemConfiguration;
use App\Models\Team;
use App\Services\PlanQuotaService;
use App\Services\Refactored\WhatsAppManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AutomaticReminderService
{
    protected PlanQuotaService $quotaService;

    public function __construct(PlanQuotaService $quotaService)
    {
        $this->quotaService = $quotaService;
    }

    public function executarParaEquipe(Team $team): array
    {
        Log::info('🤖 Iniciando envio automático de lembretes', [
            'team_id' => $team->id,
            'team_name' => $team->name,
            'timestamp' => now()->toDateTimeString()
        ]);

        try {
            $whatsAppManager = app()->makeWith(WhatsAppManager::class, [
                'team' => $team
            ]);

            $statusResult = $whatsAppManager->getConnectionStatus();
            $status = $statusResult['state'] ?? $statusResult['status'] ?? 'unknown';
            
            if (isset($statusResult['error']) && strpos($statusResult['error'], 'does not exist') !== false) {
                Log::warning('⚠️ Instância WhatsApp não configurada', [
                    'team_id' => $team->id,
                    'team_name' => $team->name
                ]);

                return [
                    'success' => false,
                    'message' => 'Instância WhatsApp não configurada. Acesse Admin > WhatsApp para configurar primeiro.',
                    'action_required' => 'configure_whatsapp',
                    'total_sent' => 0,
                    'errors' => ['WhatsApp não configurado'],
                    'team_id' => $team->id
                ];
            }
            
            if (!$statusResult['connected'] || ($status !== 'open' && $status !== 'connected')) {
                Log::warning('⚠️ WhatsApp não está conectado', [
                    'team_id' => $team->id,
                    'team_name' => $team->name,
                    'status' => $status
                ]);

                return [
                    'success' => false,
                    'message' => 'WhatsApp não está conectado. Conecte primeiro para enviar lembretes automáticos.',
                    'action_required' => 'connect_whatsapp',
                    'total_sent' => 0,
                    'errors' => ['WhatsApp desconectado'],
                    'team_id' => $team->id
                ];
            }

            $totalSent = 0;
            $errors = [];
            $today = Carbon::today();
            $threeDaysFromNow = $today->copy()->addDays(3);

            Log::info('📅 Buscando transações para envio de lembretes', [
                'team_id' => $team->id,
                'today' => $today->format('Y-m-d'),
                'three_days_from_now' => $threeDaysFromNow->format('Y-m-d')
            ]);

            $upcomingTransactions = FinancialTransaction::where('team_id', $team->id)
                ->where('type', 'receivable')
                ->where('status', 'pending')
                ->whereDate('due_date', $threeDaysFromNow)
                ->with('customer')
                ->get();

            Log::info('📋 Transações vencendo em 3 dias', [
                'team_id' => $team->id,
                'count' => $upcomingTransactions->count()
            ]);

            foreach ($upcomingTransactions as $transaction) {
                $result = $this->sendReminderForTransaction($team, $transaction, 'lembrete_3_dias', $whatsAppManager);
                if ($result['success']) {
                    $totalSent++;
                } else {
                    $errors[] = $result['error'];
                    if ($result['stop']) {
                        break;
                    }
                }
            }

            $todayTransactions = FinancialTransaction::where('team_id', $team->id)
                ->where('type', 'receivable')
                ->where('status', 'pending')
                ->whereDate('due_date', $today)
                ->with('customer')
                ->get();

            Log::info('📋 Transações vencendo hoje', [
                'team_id' => $team->id,
                'count' => $todayTransactions->count()
            ]);

            foreach ($todayTransactions as $transaction) {
                $result = $this->sendReminderForTransaction($team, $transaction, 'cobranca_vencimento', $whatsAppManager);
                if ($result['success']) {
                    $totalSent++;
                } else {
                    $errors[] = $result['error'];
                    if ($result['stop']) {
                        break;
                    }
                }
            }

            $overdueTransactions = FinancialTransaction::where('team_id', $team->id)
                ->where('type', 'receivable')
                ->where('status', 'overdue')
                ->whereDate('due_date', '<', $today)
                ->with('customer')
                ->get();

            Log::info('📋 Transações vencidas', [
                'team_id' => $team->id,
                'count' => $overdueTransactions->count()
            ]);

            foreach ($overdueTransactions as $transaction) {
                $result = $this->sendReminderForTransaction($team, $transaction, 'cobranca_vencida', $whatsAppManager);
                if ($result['success']) {
                    $totalSent++;
                } else {
                    $errors[] = $result['error'];
                    if ($result['stop']) {
                        break;
                    }
                }
            }

            Log::info('✅ Lembretes automáticos processados com sucesso', [
                'team_id' => $team->id,
                'team_name' => $team->name,
                'total_sent' => $totalSent,
                'errors_count' => count($errors)
            ]);

            return [
                'success' => true,
                'message' => "Lembretes automáticos processados com sucesso!",
                'total_sent' => $totalSent,
                'errors' => $errors,
                'team_id' => $team->id,
                'team_name' => $team->name
            ];

        } catch (\Exception $e) {
            Log::error('❌ Erro crítico ao processar lembretes automáticos', [
                'team_id' => $team->id,
                'team_name' => $team->name,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => 'Erro interno ao processar lembretes: ' . $e->getMessage(),
                'total_sent' => 0,
                'errors' => [$e->getMessage()],
                'team_id' => $team->id
            ];
        }
    }

    public function executarParaEquipes(iterable $teams): array
    {
        $results = [];
        $totalSentGlobal = 0;
        $totalErrorsGlobal = 0;
        $successfulTeams = 0;
        $failedTeams = 0;

        Log::info('🚀 Iniciando envio automático para múltiplas equipes', [
            'teams_count' => count($teams),
            'timestamp' => now()->toDateTimeString()
        ]);

        foreach ($teams as $team) {
            $result = $this->executarParaEquipe($team);
            $results[] = $result;
            
            if ($result['success']) {
                $totalSentGlobal += $result['total_sent'];
                $successfulTeams++;
            } else {
                $failedTeams++;
            }
            
            $totalErrorsGlobal += count($result['errors']);
        }

        Log::info('🏁 Envio automático para múltiplas equipes finalizado', [
            'teams_processed' => count($teams),
            'successful_teams' => $successfulTeams,
            'failed_teams' => $failedTeams,
            'total_messages_sent' => $totalSentGlobal,
            'total_errors' => $totalErrorsGlobal
        ]);

        return [
            'success' => true,
            'message' => "Processamento concluído para " . count($teams) . " equipe(s)",
            'total_sent' => $totalSentGlobal,
            'successful_teams' => $successfulTeams,
            'failed_teams' => $failedTeams,
            'results' => $results
        ];
    }

    protected function sendReminderForTransaction(Team $team, FinancialTransaction $transaction, string $type, WhatsAppManager $whatsAppManager): array
    {
        if (!$transaction->customer) {
            Log::warning('⚠️ Transação sem cliente vinculado, pulando', [
                'team_id' => $team->id,
                'transaction_id' => $transaction->id
            ]);
            return [
                'success' => false,
                'error' => "Transação #{$transaction->id} não possui cliente vinculado",
                'stop' => false
            ];
        }

        if (empty($transaction->customer->phone)) {
            Log::warning('⚠️ Cliente sem telefone, pulando', [
                'team_id' => $team->id,
                'transaction_id' => $transaction->id,
                'customer_id' => $transaction->customer->id,
                'customer_name' => $transaction->customer->name
            ]);
            return [
                'success' => false,
                'error' => "Cliente {$transaction->customer->name} não possui telefone cadastrado",
                'stop' => false
            ];
        }

        $quotaCheck = $this->quotaService->checkAndIncrement($team, 'whatsapp', 1);
        
        if (!$quotaCheck['success']) {
            Log::warning('⚠️ Quota excedida - PARANDO envio de lembretes', [
                'team_id' => $team->id,
                'transaction_id' => $transaction->id,
                'customer_name' => $transaction->customer->name,
                'error' => $quotaCheck['error']
            ]);
            
            return [
                'success' => false,
                'error' => "Limite de mensagens excedido. Não foi possível enviar para {$transaction->customer->name}",
                'stop' => true
            ];
        }
        
        $message = $this->getAutomaticMessage($type, $transaction);
        $result = $whatsAppManager->sendTextMessage($transaction->customer->phone, $message);
        
        if ($result['success']) {
            Log::info('✅ Mensagem enviada com sucesso', [
                'team_id' => $team->id,
                'transaction_id' => $transaction->id,
                'customer_id' => $transaction->customer->id,
                'customer_name' => $transaction->customer->name,
                'message_type' => $type,
                'phone' => $this->maskPhoneNumber($transaction->customer->phone)
            ]);
            
            return ['success' => true, 'stop' => false];
        } else {
            Log::error('❌ Erro ao enviar mensagem', [
                'team_id' => $team->id,
                'transaction_id' => $transaction->id,
                'customer_name' => $transaction->customer->name,
                'error' => $result['message'],
                'phone' => $this->maskPhoneNumber($transaction->customer->phone)
            ]);
            
            return [
                'success' => false,
                'error' => "Erro ao enviar para {$transaction->customer->name}: {$result['message']}",
                'stop' => false
            ];
        }
    }

    protected function getAutomaticMessage(string $type, FinancialTransaction $transaction): string
    {
        $templates = [
            'cobranca_vencimento' => 'Olá {nome}! Sua cobrança de {valor} vence hoje ({vencimento}). Por favor, efetue o pagamento para evitar juros.',
            'cobranca_vencida' => 'Olá {nome}! Sua cobrança de {valor} está em atraso desde {vencimento}. Regularize sua situação o quanto antes.',
            'lembrete_3_dias' => 'Olá {nome}! Lembramos que sua cobrança de {valor} vence em 3 dias ({vencimento}). Antecipe seu pagamento!',
            'confirmacao_pagamento' => 'Olá {nome}! Confirmamos o recebimento do seu pagamento de {valor}. Obrigado!'
        ];

        $templateCategory = null;
        $triggerType = null;
        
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
        
        if ($templateCategory) {
            $query = NotificationRule::where('team_id', $transaction->team_id)
                ->where('template_category', $templateCategory)
                ->where('is_active', true);
                
            if ($triggerType) {
                $query->where('trigger_type', $triggerType);
            }
            
            $rule = $query->first();
            
            if ($rule) {
                return $rule->replaceVariables($transaction->customer, $transaction);
            }
        }
        
        $template = $templates[$type] ?? 'Olá {nome}! Temos uma mensagem sobre sua cobrança de {valor}.';
        
        return $this->processMessageTemplate($template, $transaction);
    }

    protected function processMessageTemplate(string $template, FinancialTransaction $transaction): string
    {
        $variables = [
            '{customer_name}' => $transaction->customer->name ?? 'Cliente',
            '{nome}' => $transaction->customer->name ?? 'Cliente',
            '{amount}' => 'R$ ' . number_format($transaction->amount, 2, ',', '.'),
            '{valor}' => 'R$ ' . number_format($transaction->amount, 2, ',', '.'),
            '{due_date}' => Carbon::parse($transaction->due_date)->format('d/m/Y'),
            '{vencimento}' => Carbon::parse($transaction->due_date)->format('d/m/Y'),
            '{days_overdue}' => (int) max(0, Carbon::today()->diffInDays(Carbon::parse($transaction->due_date), false)),
            '{description}' => $transaction->description ?? 'Cobrança',
            '{descricao}' => $transaction->description ?? 'Cobrança',
            '{customer_phone}' => $transaction->customer->phone ?? 'Não informado',
            '{customer_email}' => $transaction->customer->email ?? 'Não informado',
            '{data_transacao}' => Carbon::parse($transaction->created_at)->format('d/m/Y'),
            '{empresa}' => SystemConfiguration::getForTeam($transaction->team_id, 'company_name', 'Nossa Empresa')
        ];
        
        return str_replace(array_keys($variables), array_values($variables), $template);
    }

    protected function maskPhoneNumber(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return $phone;
        }
        
        return substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 4) . substr($phone, -2);
    }
}
