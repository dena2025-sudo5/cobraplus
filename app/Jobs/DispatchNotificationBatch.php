<?php

namespace App\Jobs;

use App\Models\NotificationRule;
use App\Models\FinancialTransaction;
use App\Services\AntiSpamService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class DispatchNotificationBatch implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $timeout = 120;
    public int $tries = 2;

    public function __construct(
        public int $ruleId
    ) {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $startTime = microtime(true);
        
        try {
            $rule = NotificationRule::with('team')->find($this->ruleId);

            if (!$rule || !$rule->is_active) {
                Log::warning('DispatchNotificationBatch: Regra não encontrada ou inativa', [
                    'rule_id' => $this->ruleId,
                    'job_id' => $this->job->getJobId()
                ]);
                return;
            }

            // 🚫 PULAR regras de confirmação - elas são disparadas apenas quando marcar como pago
            if ($rule->template_category === 'confirmacao') {
                Log::info('DispatchNotificationBatch: Regra de confirmação ignorada - deve ser disparada apenas no markAsPaid', [
                    'rule_id' => $rule->id,
                    'rule_name' => $rule->name,
                    'team_id' => $rule->team_id,
                    'template_category' => 'confirmacao',
                    'job_id' => $this->job->getJobId()
                ]);
                return;
            }

            if (!$this->isWithinScheduledTimeWindow($rule)) {
                Log::info('DispatchNotificationBatch: Fora da janela de horário', [
                    'rule_id' => $rule->id,
                    'rule_name' => $rule->name,
                    'scheduled_time' => $rule->scheduled_time
                ]);
                return;
            }

            $transactions = $this->getEligibleTransactions($rule);

            if ($transactions->isEmpty()) {
                Log::info('DispatchNotificationBatch: Nenhuma transação elegível', [
                    'rule_id' => $rule->id,
                    'rule_name' => $rule->name
                ]);
                return;
            }

            $dispatched = 0;
            $skipped = 0;

            foreach ($transactions as $transaction) {
                if (AntiSpamService::canSendMessage($rule, $transaction)) {
                    SendNotificationMessage::dispatch($rule->id, $transaction->id);
                    $dispatched++;
                } else {
                    $skipped++;
                }
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            Log::info('DispatchNotificationBatch: Jobs de envio disparados', [
                'job_id' => $this->job->getJobId(),
                'rule_id' => $rule->id,
                'rule_name' => $rule->name,
                'team_id' => $rule->team_id,
                'total_transactions' => $transactions->count(),
                'dispatched' => $dispatched,
                'skipped_spam' => $skipped,
                'duration_ms' => $duration,
                'architecture_version' => 'queue_v1'
            ]);

        } catch (Exception $e) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);

            Log::error('DispatchNotificationBatch: Erro ao processar batch', [
                'job_id' => $this->job->getJobId(),
                'rule_id' => $this->ruleId,
                'error' => $e->getMessage(),
                'duration_ms' => $duration,
                'attempt' => $this->attempts()
            ]);

            throw $e;
        }
    }

    private function getEligibleTransactions(NotificationRule $rule)
    {
        $query = FinancialTransaction::query()
            ->where('team_id', $rule->team_id)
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

    private function isWithinScheduledTimeWindow(NotificationRule $rule): bool
    {
        $scheduledTime = $rule->getRawOriginal('scheduled_time');
        
        if (!$scheduledTime) {
            return true;
        }

        // Garantir que estamos usando o timezone da aplicação (America/Sao_Paulo)
        $appTimezone = config('app.timezone', 'America/Sao_Paulo');
        
        // Pegar horário atual no timezone da aplicação
        $now = Carbon::now($appTimezone);
        
        // Criar objetos Carbon para o horário agendado (hoje no timezone correto)
        $scheduledTimeStart = Carbon::parse($now->format('Y-m-d') . ' ' . $scheduledTime, $appTimezone);
        $scheduledTimeEnd = Carbon::parse($now->format('Y-m-d') . ' ' . $scheduledTime, $appTimezone)->addMinutes(4);
        
        $isWithinWindow = $now->between($scheduledTimeStart, $scheduledTimeEnd);
        
        Log::info('DispatchNotificationBatch: Verificação de janela de horário', [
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

    public function failed(Exception $exception): void
    {
        Log::error('DispatchNotificationBatch: Job falhou após todas as tentativas', [
            'job_id' => $this->job->getJobId(),
            'rule_id' => $this->ruleId,
            'error' => $exception->getMessage(),
            'total_attempts' => $this->attempts()
        ]);
    }
}
