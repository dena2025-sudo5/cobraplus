<?php

namespace App\Console\Commands;

use App\Models\NotificationRule;
use App\Models\NotificationHistory;
use App\Models\FinancialTransaction;
use App\Models\Team;
use App\Jobs\DispatchNotificationBatch;
use App\Services\AntiSpamService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessNotificationRules extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:process-rules 
                            {--team-id= : Process rules for specific team only}
                            {--dry-run : Show what would be sent without actually sending}
                            {--queue : Use queue mode (async) instead of sync}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Processar regras de notificação automáticas (Sync/Async com Filas)';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $teamId = $this->option('team-id');
        $dryRun = $this->option('dry-run');
        $useQueue = $this->option('queue') || env('NOTIFICATION_QUEUE_ENABLED', false);
        
        if ($useQueue) {
            $this->info('🚀 Iniciando processamento de regras de notificação (MODO FILA - ASYNC)...');
        } else {
            $this->info('🚀 Iniciando processamento de regras de notificação (MODO SÍNCRONO)...');
        }
        
        if ($dryRun) {
            $this->warn('⚠️  Modo DRY-RUN ativo - nenhuma mensagem será enviada');
        }

        try {
            $totalProcessed = 0;
            $totalSent = 0;
            $errors = 0;

            // Buscar regras ativas
            $query = NotificationRule::query()->where('is_active', true);
            
            if ($teamId) {
                $query->where('team_id', $teamId);
                $this->info("🎯 Processando apenas team_id: {$teamId}");
            }

            $rules = $query->get();
            
            if ($rules->isEmpty()) {
                $this->warn('⚠️  Nenhuma regra ativa encontrada');
                return 0;
            }

            $this->info("📋 Encontradas {$rules->count()} regras ativas");

            // Processar cada regra
            foreach ($rules as $rule) {
                $this->info("🔄 Processando regra: {$rule->name} (Team: {$rule->team_id})");
                
                try {
                    // 🚫 PULAR regras de confirmação - elas são disparadas apenas quando marcar como pago
                    if ($rule->template_category === 'confirmacao') {
                        $this->line("⏭️  Pulando regra de confirmação (disparada apenas no markAsPaid): {$rule->name}");
                        
                        Log::info('Regra de confirmação ignorada no CRON - deve ser disparada apenas no markAsPaid', [
                            'rule_id' => $rule->id,
                            'rule_name' => $rule->name,
                            'team_id' => $rule->team_id,
                            'template_category' => 'confirmacao'
                        ]);
                        
                        continue;
                    }
                    
                    if ($useQueue && !$dryRun) {
                        $this->processRuleQueue($rule);
                        $totalProcessed++;
                    } else {
                        $sent = $this->processRule($rule, $dryRun);
                        $totalSent += $sent;
                        $totalProcessed++;
                        
                        if ($sent > 0) {
                            $this->info("✅ Regra processada: {$sent} mensagens " . ($dryRun ? 'seriam enviadas' : 'enviadas'));
                        } else {
                            $this->line("ℹ️  Regra processada: nenhuma mensagem elegível");
                        }
                    }
                    
                } catch (\Exception $e) {
                    $errors++;
                    $this->error("❌ Erro na regra {$rule->name}: {$e->getMessage()}");
                    
                    Log::error('Erro no processamento de regra de notificação', [
                        'rule_id' => $rule->id,
                        'rule_name' => $rule->name,
                        'team_id' => $rule->team_id,
                        'error' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine()
                    ]);
                }
            }

            // Resumo final
            $this->info('📊 RESUMO DA EXECUÇÃO:');
            $this->info("   Regras processadas: {$totalProcessed}");
            $this->info("   Mensagens " . ($dryRun ? 'que seriam enviadas' : 'enviadas') . ": {$totalSent}");
            
            if ($errors > 0) {
                $this->error("   Erros encontrados: {$errors}");
            }

            // Log da execução
            Log::info('Comando notifications:process-rules executado', [
                'total_rules' => $totalProcessed,
                'total_sent' => $totalSent,
                'errors' => $errors,
                'dry_run' => $dryRun,
                'team_id' => $teamId,
                'executed_at' => now()->toDateTimeString()
            ]);

            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Erro crítico: {$e->getMessage()}");
            
            Log::error('Erro crítico no comando notifications:process-rules', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'executed_at' => now()->toDateTimeString()
            ]);

            return 1;
        }
    }

    /**
     * Process a single notification rule using queue (async)
     */
    private function processRuleQueue(NotificationRule $rule): void
    {
        DispatchNotificationBatch::dispatch($rule->id);
        
        $this->info("✅ Regra enfileirada: {$rule->name} (ID: {$rule->id})");
        
        Log::info('Regra de notificação enfileirada', [
            'rule_id' => $rule->id,
            'rule_name' => $rule->name,
            'team_id' => $rule->team_id,
            'mode' => 'queue',
            'architecture_version' => 'queue_v1'
        ]);
    }

    /**
     * Process a single notification rule (sync mode)
     */
    private function processRule(NotificationRule $rule, bool $dryRun = false): int
    {
        if (!$this->isWithinScheduledTimeWindow($rule)) {
            $this->line("⏰ Regra {$rule->name} fora da janela de horário - pulando");
            return 0;
        }

        $sent = 0;
        $transactions = $this->getEligibleTransactions($rule);

        foreach ($transactions as $transaction) {
            // Usar AntiSpamService para verificação robusta
            if (AntiSpamService::canSendMessage($rule, $transaction)) {
                if (!$dryRun) {
                    $this->sendNotification($rule, $transaction);
                }
                $sent++;
                
                // Rate limiting - delay entre envios
                if (!$dryRun && $sent > 0) {
                    usleep(500000); // 0.5 segundo entre mensagens
                }
            }
        }

        return $sent;
    }

    /**
     * Get transactions eligible for the rule
     */
    private function getEligibleTransactions(NotificationRule $rule)
    {
        $query = FinancialTransaction::query()->where('team_id', $rule->team_id)
            ->where('type', 'receivable')
            ->where('status', 'pending')
            ->with(['customer', 'product']);

        $targetDate = match($rule->trigger_type) {
            'before_due' => now()->addDays($rule->days_offset)->toDateString(),
            'on_due' => now()->toDateString(),
            'after_due' => now()->subDays($rule->days_offset)->toDateString(),
        };

        return $query->whereDate('due_date', $targetDate)->get();
    }

    /**
     * Check if notification should be sent
     */
    private function shouldSendNotification(NotificationRule $rule, FinancialTransaction $transaction): bool
    {
        // Verificar se já foi enviado (para frequency = once)
        if ($rule->frequency === 'once') {
            $alreadySent = NotificationHistory::query()->where('notification_rule_id', $rule->id)
                ->where('financial_transaction_id', $transaction->id)
                ->whereDate('sent_at', now()->toDateString())
                ->exists();
                
            if ($alreadySent) {
                return false;
            }
        }

        // Verificar se cliente tem telefone válido
        if (empty($transaction->customer->phone)) {
            return false;
        }

        return true;
    }

    /**
     * Send notification via WhatsApp usando Nova Arquitetura 10/10
     */
    private function sendNotification(NotificationRule $rule, FinancialTransaction $transaction): void
    {
        try {
            $message = $rule->replaceVariables($transaction->customer, $transaction);
            $phone = $transaction->customer->phone;

            // 🚀 Nova Arquitetura 10/10 - WhatsAppManager com injeção de dependência
            $team = Team::query()->where('id', $rule->team_id)->first();
            
            if (!$team) {
                throw new \Exception("Team não encontrado: {$rule->team_id}");
            }
            
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            // Enviar via WhatsApp usando nova arquitetura
            $response = $whatsAppManager->sendTextMessage($phone, $message);
            
            if (!$response['success']) {
                throw new \Exception($response['message'] ?? 'Erro ao enviar mensagem');
            }
            
            // Registrar histórico
            NotificationHistory::query()->create([
                'team_id' => $rule->team_id,
                'notification_rule_id' => $rule->id,
                'customer_id' => $transaction->customer_id,
                'financial_transaction_id' => $transaction->id,
                'message_content' => $message,
                'phone_number' => $this->maskPhoneNumber($phone),
                'status' => 'sent',
                'whatsapp_response' => $response,
                'sent_at' => now(),
                'architecture_version' => '10/10' // Marca que foi enviado com nova arquitetura
            ]);
            
            Log::info('🚀 Notificação processada com Nova Arquitetura 10/10', [
                'rule_id' => $rule->id,
                'transaction_id' => $transaction->id,
                'customer_phone' => $this->maskPhoneNumber($phone),
                'team_id' => $rule->team_id,
                'architecture_version' => '10/10'
            ]);

        } catch (\Exception $e) {
            // Registrar erro
            NotificationHistory::query()->create([
                'team_id' => $rule->team_id,
                'notification_rule_id' => $rule->id,
                'customer_id' => $transaction->customer_id,
                'financial_transaction_id' => $transaction->id,
                'message_content' => $message ?? '',
                'phone_number' => $this->maskPhoneNumber($phone ?? ''),
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'sent_at' => now(),
                'architecture_version' => '10/10'
            ]);
            
            Log::error('❌ Erro ao processar notificação com Nova Arquitetura', [
                'rule_id' => $rule->id,
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
                'architecture_version' => '10/10'
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Mascara número de telefone para logs seguros (Nova Arquitetura 10/10)
     */
    private function maskPhoneNumber(string $number): string
    {
        if (strlen($number) <= 4) {
            return str_repeat('*', strlen($number));
        }
        
        return substr($number, 0, 2) . str_repeat('*', strlen($number) - 4) . substr($number, -2);
    }

    /**
     * Verifica se está dentro da janela de tempo programada
     * Janela de tolerância: 4 minutos após o horário programado (alinhado com scheduler de 5 min)
     * Se scheduled_time for null, retorna true (backward compatible)
     */
    private function isWithinScheduledTimeWindow(NotificationRule $rule): bool
    {
        // Pega o valor original do banco (HH:MM:SS) sem passar pelo accessor
        $scheduledTime = $rule->getRawOriginal('scheduled_time');
        
        if (!$scheduledTime) {
            Log::info("Regra sem horário específico - processando em qualquer horário", [
                'rule_id' => $rule->id,
                'rule_name' => $rule->name
            ]);
            return true;
        }

        // Garantir que estamos usando o timezone da aplicação (America/Sao_Paulo)
        $appTimezone = config('app.timezone', 'America/Sao_Paulo');
        
        // Pegar horário atual no timezone da aplicação
        $now = \Carbon\Carbon::now($appTimezone);
        
        // Criar objetos Carbon para o horário agendado (hoje no timezone correto)
        $scheduledTimeStart = \Carbon\Carbon::parse($now->format('Y-m-d') . ' ' . $scheduledTime, $appTimezone);
        $scheduledTimeEnd = \Carbon\Carbon::parse($now->format('Y-m-d') . ' ' . $scheduledTime, $appTimezone)->addMinutes(4);
        
        $isWithinWindow = $now->between($scheduledTimeStart, $scheduledTimeEnd);
        
        Log::info("Verificação de janela de horário", [
            'rule_id' => $rule->id,
            'rule_name' => $rule->name,
            'scheduled_time_raw' => $scheduledTime,
            'scheduled_time_start' => $scheduledTimeStart->format('Y-m-d H:i:s'),
            'scheduled_time_end' => $scheduledTimeEnd->format('Y-m-d H:i:s'),
            'current_time' => $now->format('Y-m-d H:i:s'),
            'is_within_window' => $isWithinWindow,
            'timezone' => $appTimezone
        ]);
        
        return $isWithinWindow;
    }
}