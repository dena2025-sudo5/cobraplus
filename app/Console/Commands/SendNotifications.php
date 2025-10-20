<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\NotificationRule;
use App\Models\FinancialTransaction;
use App\Models\NotificationHistory;
use App\Models\Team;
// ❌ REMOVIDO - Arquitetura antiga
// use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SendNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:send {--team= : ID específico do time} {--dry-run : Executar sem enviar mensagens}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Executa as regras de notificação automática para cobranças (Nova Arquitetura 10/10)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Iniciando execução das regras de notificação (Nova Arquitetura 10/10)...');
        
        $teamId = $this->option('team');
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->warn('⚠️  Modo DRY-RUN ativado - Nenhuma mensagem será enviada');
        }
        
        $this->info('🏗️  Usando Nova Arquitetura 10/10 com WhatsAppManager refatorado');
        
        // Buscar times para processar
        $teams = $teamId ? Team::where('id', $teamId)->get() : Team::all();
        
        if ($teams->isEmpty()) {
            $this->error('❌ Nenhum time encontrado');
            return 1;
        }
        
        $totalSent = 0;
        $totalErrors = 0;
        
        foreach ($teams as $team) {
            $this->info("\n📋 Processando time: {$team->name} (ID: {$team->id})");
            
            // Buscar regras ativas do time
            $rules = NotificationRule::where('team_id', $team->id)
                ->where('is_active', true)
                ->get();
                
            if ($rules->isEmpty()) {
                $this->warn('   ⚠️  Nenhuma regra ativa encontrada');
                continue;
            }
            
            $this->info("   📝 Encontradas {$rules->count()} regras ativas");
            
            foreach ($rules as $rule) {
                $this->info("\n   🔄 Processando regra: {$rule->name}");
                
                try {
                    $result = $this->processRule($rule, $dryRun);
                    $totalSent += $result['sent'];
                    $totalErrors += $result['errors'];
                    
                    if ($result['sent'] > 0) {
                        $this->info("      ✅ {$result['sent']} notificações enviadas");
                    }
                    
                    if ($result['errors'] > 0) {
                        $this->error("      ❌ {$result['errors']} erros");
                    }
                    
                    if ($result['sent'] === 0 && $result['errors'] === 0) {
                        $this->comment('      ℹ️  Nenhuma transação elegível encontrada');
                    }
                    
                } catch (\Exception $e) {
                    $this->error("      ❌ Erro ao processar regra: {$e->getMessage()}");
                    Log::error('Erro ao processar regra de notificação', [
                        'rule_id' => $rule->id,
                        'team_id' => $team->id,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    $totalErrors++;
                }
            }
        }
        
        $this->info("\n🎯 Execução finalizada!");
        $this->info("   📤 Total de notificações enviadas: {$totalSent}");
        
        if ($totalErrors > 0) {
            $this->error("   ❌ Total de erros: {$totalErrors}");
        }
        
        return $totalErrors > 0 ? 1 : 0;
    }
    
    /**
     * Processa uma regra específica
     */
    private function processRule(NotificationRule $rule, bool $dryRun = false): array
    {
        $sent = 0;
        $errors = 0;
        
        // Calcular a data de referência baseada na regra
        $referenceDate = $this->calculateReferenceDate($rule);
        
        // Buscar transações elegíveis
        $transactions = $this->getEligibleTransactions($rule, $referenceDate);
        
        foreach ($transactions as $transaction) {
            try {
                if (!$dryRun) {
                    $this->sendNotification($rule, $transaction);
                }
                $sent++;
                
            } catch (\Exception $e) {
                $errors++;
                Log::error('Erro ao enviar notificação', [
                    'rule_id' => $rule->id,
                    'transaction_id' => $transaction->id,
                    'customer_id' => $transaction->customer_id,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return ['sent' => $sent, 'errors' => $errors];
    }
    
    /**
     * Calcula a data de referência baseada no tipo de trigger
     */
    private function calculateReferenceDate(NotificationRule $rule): Carbon
    {
        $today = Carbon::today();
        
        switch ($rule->trigger_type) {
            case 'before_due':
                return $today->copy()->addDays($rule->days_offset);
                
            case 'on_due':
                return $today;
                
            case 'after_due':
                return $today->copy()->subDays($rule->days_offset);
                
            default:
                throw new \InvalidArgumentException("Tipo de trigger inválido: {$rule->trigger_type}");
        }
    }
    
    /**
     * Busca transações elegíveis para a regra
     */
    private function getEligibleTransactions(NotificationRule $rule, Carbon $referenceDate)
    {
        $query = FinancialTransaction::where('team_id', $rule->team_id)
            ->where('status', 'pending')
            ->where('due_date', $referenceDate->format('Y-m-d'))
            ->with(['customer']);
            
        // Se a frequência for 'once', verificar se já foi enviada
        if ($rule->frequency === 'once') {
            $query->whereDoesntHave('notificationHistory', function($q) use ($rule) {
                $q->where('notification_rule_id', $rule->id);
            });
        }
        
        // Se a frequência for 'daily', verificar se já foi enviada hoje
        if ($rule->frequency === 'daily') {
            $query->whereDoesntHave('notificationHistory', function($q) use ($rule) {
                $q->where('notification_rule_id', $rule->id)
                  ->whereDate('created_at', Carbon::today());
            });
        }
        
        return $query->get();
    }
    
    /**
     * Envia a notificação usando Nova Arquitetura 10/10
     */
    private function sendNotification(NotificationRule $rule, FinancialTransaction $transaction)
    {
        // 🚀 Nova Arquitetura 10/10 - WhatsAppManager com injeção de dependência
        $team = Team::find($rule->team_id);
        
        if (!$team) {
            throw new \Exception("Team não encontrado: {$rule->team_id}");
        }
        
        $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
            'team' => $team
        ]);
        
        // Processar template da mensagem
        $message = $this->processMessageTemplate($rule->message_template, $transaction);
        
        try {
            // Enviar mensagem usando nova arquitetura
            $response = $whatsAppManager->sendTextMessage(
                $transaction->customer->phone,
                $message
            );
            
            if (!$response['success']) {
                throw new \Exception($response['message'] ?? 'Erro ao enviar mensagem');
            }
            
            // Registrar no histórico
            NotificationHistory::create([
                'team_id' => $rule->team_id,
                'notification_rule_id' => $rule->id,
                'customer_id' => $transaction->customer_id,
                'financial_transaction_id' => $transaction->id,
                'message' => $message,
                'status' => 'sent',
                'sent_at' => now(),
                'response_data' => $response,
                'architecture_version' => '10/10' // Marca que foi enviado com nova arquitetura
            ]);
            
            Log::info('🚀 Notificação enviada com Nova Arquitetura 10/10', [
                'rule_id' => $rule->id,
                'transaction_id' => $transaction->id,
                'customer_phone' => $this->maskPhoneNumber($transaction->customer->phone),
                'team_id' => $rule->team_id,
                'architecture_version' => '10/10'
            ]);
            
        } catch (\Exception $e) {
            // Registrar erro no histórico
            NotificationHistory::create([
                'team_id' => $rule->team_id,
                'notification_rule_id' => $rule->id,
                'customer_id' => $transaction->customer_id,
                'financial_transaction_id' => $transaction->id,
                'message' => $message,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'sent_at' => now(),
                'architecture_version' => '10/10'
            ]);
            
            Log::error('❌ Erro ao enviar notificação com Nova Arquitetura', [
                'rule_id' => $rule->id,
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
                'architecture_version' => '10/10'
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Processa o template da mensagem substituindo variáveis
     */
    private function processMessageTemplate(string $template, FinancialTransaction $transaction): string
    {
        $variables = [
            '{customer_name}' => $transaction->customer->name,
            '{amount}' => 'R$ ' . number_format($transaction->amount, 2, ',', '.'),
            '{due_date}' => Carbon::parse($transaction->due_date)->format('d/m/Y'),
            '{days_overdue}' => max(0, Carbon::today()->diffInDays(Carbon::parse($transaction->due_date), false)),
            '{description}' => $transaction->description ?? 'Cobrança',
            '{customer_phone}' => $transaction->customer->phone,
            '{customer_email}' => $transaction->customer->email ?? 'Não informado'
        ];
        
        return str_replace(array_keys($variables), array_values($variables), $template);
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
}
