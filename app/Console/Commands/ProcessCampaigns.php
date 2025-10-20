<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Models\CampaignExecution;
use App\Models\CampaignContact;
use App\Models\FinancialTransaction;
use App\Models\Team;
use App\Jobs\ProcessBulkCampaign;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProcessCampaigns extends Command
{
    protected $signature = 'campaigns:process 
                            {--team-id= : Process campaigns for specific team only}
                            {--dry-run : Show what would be processed without actually processing}';

    protected $description = 'Processar campanhas automáticas baseadas em triggers (vencimento, atraso, agendado)';

    public function handle()
    {
        $teamId = $this->option('team-id');
        $dryRun = $this->option('dry-run');
        
        $this->info('🚀 Iniciando processamento de campanhas automáticas...');
        
        if ($dryRun) {
            $this->warn('⚠️  Modo DRY-RUN ativo - nenhuma campanha será executada');
        }

        try {
            $totalProcessed = 0;
            $totalExecutions = 0;
            $errors = 0;

            $query = Campaign::query()
                ->active();
            
            if ($teamId) {
                $query->where('team_id', $teamId);
                $this->info("🎯 Processando apenas team_id: {$teamId}");
            }

            $campaigns = $query->get();
            
            if ($campaigns->isEmpty()) {
                $this->warn('⚠️  Nenhuma campanha ativa encontrada');
                return 0;
            }

            $this->info("📋 Encontradas {$campaigns->count()} campanhas ativas");

            foreach ($campaigns as $campaign) {
                $this->info("🔄 Processando campanha: {$campaign->name} (Team: {$campaign->team_id})");
                
                try {
                    $eligibleTransactions = $this->getEligibleTransactions($campaign);
                    
                    if ($eligibleTransactions->isEmpty()) {
                        $this->line("ℹ️  Nenhuma transação elegível para campanha {$campaign->name}");
                        continue;
                    }
                    
                    $this->info("   Encontradas {$eligibleTransactions->count()} transações elegíveis");
                    
                    if ($dryRun) {
                        $this->line("   [DRY-RUN] Criaria {$eligibleTransactions->count()} execuções");
                        $totalProcessed++;
                        continue;
                    }
                    
                    $executionsCreated = $this->createCampaignExecutions($campaign, $eligibleTransactions);
                    $totalExecutions += $executionsCreated;
                    $totalProcessed++;
                    
                    if ($executionsCreated > 0) {
                        $this->info("✅ Campanha processada: {$executionsCreated} execuções criadas");
                    }
                    
                } catch (\Exception $e) {
                    $errors++;
                    $this->error("❌ Erro na campanha {$campaign->name}: {$e->getMessage()}");
                    
                    Log::error('Erro no processamento de campanha', [
                        'campaign_id' => $campaign->id,
                        'campaign_name' => $campaign->name,
                        'team_id' => $campaign->team_id,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            }

            $this->info('📊 RESUMO DA EXECUÇÃO:');
            $this->table(
                ['Métrica', 'Valor'],
                [
                    ['Campanhas processadas', $totalProcessed],
                    ['Execuções criadas', $totalExecutions],
                    ['Erros', $errors],
                    ['Status', $dryRun ? 'DRY-RUN' : 'EXECUTADO']
                ]
            );

            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Erro crítico: ' . $e->getMessage());
            
            Log::error('Erro crítico no processamento de campanhas', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }

    private function getEligibleTransactions(Campaign $campaign)
    {
        $query = FinancialTransaction::query()
            ->where('team_id', $campaign->team_id)
            ->where('type', 'receivable')
            ->where('status', '!=', 'paid')
            ->whereNotNull('customer_id')
            ->whereHas('customer', function($q) {
                $q->whereNotNull('phone');
            });

        $triggerDays = $campaign->trigger_days ?? 0;
        $today = Carbon::today();

        switch ($campaign->trigger_type) {
            case 'vencimento':
                if ($triggerDays < 0) {
                    $targetDate = $today->copy()->addDays(abs($triggerDays));
                    $query->whereDate('due_date', $targetDate);
                } elseif ($triggerDays > 0) {
                    $targetDate = $today->copy()->subDays($triggerDays);
                    $query->whereDate('due_date', $targetDate)
                          ->where('status', 'overdue');
                } else {
                    $query->whereDate('due_date', $today);
                }
                break;

            case 'atraso':
                $targetDate = $today->copy()->subDays(abs($triggerDays));
                $query->whereDate('due_date', $targetDate)
                      ->where('status', 'overdue');
                break;

            case 'agendado':
                $triggerTime = $campaign->trigger_time ?? '09:00:00';
                $now = Carbon::now();
                $scheduledTime = Carbon::parse($today->format('Y-m-d') . ' ' . $triggerTime);
                
                if ($now->lessThan($scheduledTime)) {
                    return collect();
                }
                
                $query->where('status', 'pending');
                break;

            case 'manual':
            default:
                return collect();
        }

        $alreadyProcessedToday = CampaignExecution::where('campaign_id', $campaign->id)
            ->whereDate('created_at', $today)
            ->pluck('financial_transaction_id')
            ->toArray();

        if (!empty($alreadyProcessedToday)) {
            $query->whereNotIn('id', $alreadyProcessedToday);
        }

        return $query->with('customer')->get();
    }

    private function createCampaignExecutions(Campaign $campaign, $transactions)
    {
        $executionsCreated = 0;
        $template = $campaign->templates()->where('attempt_number', 1)->first();
        
        if (!$template) {
            Log::warning('Campanha sem template para tentativa 1', [
                'campaign_id' => $campaign->id,
                'campaign_name' => $campaign->name
            ]);
            return 0;
        }

        foreach ($transactions as $transaction) {
            try {
                DB::beginTransaction();

                $execution = CampaignExecution::create([
                    'team_id' => $campaign->team_id,
                    'user_id' => $campaign->user_id ?? auth()->id(),
                    'campaign_id' => $campaign->id,
                    'customer_id' => $transaction->customer_id,
                    'financial_transaction_id' => $transaction->id,
                    'campaign_name' => $campaign->name,
                    'message_type' => $template->message_type,
                    'message_template' => $template->message_content,
                    'media_path' => $template->media_path,
                    'scheduled_at' => now(),
                    'status' => 'pendente',
                    'attempt_number' => 1,
                    'total_contacts' => 1,
                    'total_messages' => 1,
                    'messages_sent' => 0,
                    'messages_failed' => 0,
                    'pending_count' => 1,
                    'success_count' => 0,
                    'failed_count' => 0,
                    'delay_between_messages' => 2,
                    'max_retries' => $campaign->max_attempts ?? 3,
                    'progress_percentage' => 0,
                    'execution_type' => 'automatic',
                    'filters_applied' => [
                        'trigger_type' => $campaign->trigger_type,
                        'trigger_days' => $campaign->trigger_days,
                        'transaction_id' => $transaction->id
                    ]
                ]);

                $contact = CampaignContact::create([
                    'team_id' => $campaign->team_id,
                    'campaign_execution_id' => $execution->id,
                    'customer_id' => $transaction->customer_id,
                    'name' => $transaction->customer->name,
                    'phone' => $transaction->customer->phone,
                    'custom_message' => null,
                    'variables' => [
                        'valor' => $transaction->formatted_amount,
                        'vencimento' => $transaction->due_date,
                        'dias_atraso' => $transaction->days_overdue ?? 0,
                        'referencia' => $transaction->reference_number ?? ''
                    ],
                    'source' => 'campaign_automation',
                    'status' => 'pending',
                    'retry_count' => 0
                ]);

                ProcessBulkCampaign::dispatch($execution->id)
                    ->onQueue('campaigns');

                DB::commit();
                $executionsCreated++;

                Log::info('Execução de campanha automática criada', [
                    'campaign_id' => $campaign->id,
                    'execution_id' => $execution->id,
                    'transaction_id' => $transaction->id,
                    'customer_id' => $transaction->customer_id
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                
                Log::error('Erro ao criar execução de campanha', [
                    'campaign_id' => $campaign->id,
                    'transaction_id' => $transaction->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $executionsCreated;
    }
}
