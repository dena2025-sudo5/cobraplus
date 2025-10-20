<?php

namespace App\Jobs;

use App\Models\NotificationRule;
use App\Models\NotificationHistory;
use App\Models\FinancialTransaction;
use App\Models\Team;
use App\Services\Refactored\WhatsAppManager;
use App\Services\NotificationThrottleService;
use App\Services\AntiSpamService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class SendNotificationMessage implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $timeout = 90;
    public int $tries = 3;
    public array $backoff = [30, 60, 120];

    public function __construct(
        public int $ruleId,
        public int $transactionId
    ) {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $startTime = microtime(true);
        $lock = null; // Variável para controlar lock
        
        try {
            $rule = NotificationRule::find($this->ruleId);
            $transaction = FinancialTransaction::with(['customer', 'product'])->find($this->transactionId);

            if (!$rule || !$transaction) {
                Log::warning('SendNotificationMessage: Regra ou transação não encontrada', [
                    'rule_id' => $this->ruleId,
                    'transaction_id' => $this->transactionId,
                    'job_id' => $this->job->getJobId()
                ]);
                return;
            }

            // 🚫 BLOQUEAR regras de confirmação neste job - confirmações devem ser disparadas APENAS via markAsPaid()
            if ($rule->template_category === 'confirmacao') {
                Log::warning('SendNotificationMessage: Regra de confirmação BLOQUEADA - deve ser disparada apenas via markAsPaid()', [
                    'job_id' => $this->job->getJobId(),
                    'rule_id' => $rule->id,
                    'rule_name' => $rule->name,
                    'transaction_id' => $transaction->id,
                    'team_id' => $rule->team_id,
                    'template_category' => 'confirmacao',
                    'reason' => 'Confirmações só devem ser enviadas quando transação é marcada como paga'
                ]);
                return;
            }

            if (!$transaction->customer || empty($transaction->customer->phone)) {
                Log::warning('SendNotificationMessage: Cliente sem telefone', [
                    'transaction_id' => $this->transactionId,
                    'customer_id' => $transaction->customer_id ?? null
                ]);
                return;
            }

            // 🔒 VERIFICAÇÃO ANTI-SPAM COM LOCK ATÔMICO POR CLIENTE
            // Criar chave única para lock baseado apenas no cliente
            // Isso previne race conditions quando múltiplas regras processam o mesmo cliente
            $lockKey = "antispam_lock:customer:{$transaction->customer_id}";
            
            // Tentar adquirir lock por 120 segundos (maior que timeout do job de 90s)
            // Isso garante que o lock não expire durante o envio, mesmo com respostas lentas do WhatsApp
            $lock = Cache::lock($lockKey, 120);
            
            if (!$lock->get()) {
                Log::warning('SendNotificationMessage: Não foi possível adquirir lock anti-spam, cliente já está sendo processado', [
                    'rule_id' => $rule->id,
                    'customer_id' => $transaction->customer_id,
                    'transaction_id' => $transaction->id,
                    'lock_key' => $lockKey
                ]);
                return;
            }

            try {
                // Verificar anti-spam dentro do lock para evitar race conditions
                if (!AntiSpamService::canSendMessage($rule, $transaction)) {
                    Log::info('SendNotificationMessage: Mensagem bloqueada pelo anti-spam', [
                        'rule_id' => $rule->id,
                        'customer_id' => $transaction->customer_id,
                        'transaction_id' => $transaction->id,
                        'job_id' => $this->job->getJobId()
                    ]);
                    return;
                }

                $message = $rule->replaceVariables($transaction->customer, $transaction);
                $phone = $transaction->customer->phone;

                $team = Team::find($rule->team_id);
                
                if (!$team) {
                    throw new Exception("Team não encontrado: {$rule->team_id}");
                }

                $response = null;
                
                $allowed = NotificationThrottleService::attemptSend($rule->team_id, function() use ($team, $phone, $message, &$response) {
                    $whatsAppManager = app()->makeWith(WhatsAppManager::class, [
                        'team' => $team
                    ]);
                    $response = $whatsAppManager->sendTextMessage($phone, $message);
                });

                if (!$allowed) {
                    Log::warning('SendNotificationMessage: Limite de taxa excedido, reagendando', [
                        'rule_id' => $rule->id,
                        'team_id' => $rule->team_id,
                        'transaction_id' => $transaction->id
                    ]);
                    $this->release(30);
                    return;
                }

                if (!$response || !$response['success']) {
                    throw new Exception($response['message'] ?? 'Erro ao enviar mensagem');
                }

                NotificationHistory::create([
                    'team_id' => $rule->team_id,
                    'notification_rule_id' => $rule->id,
                    'customer_id' => $transaction->customer_id,
                    'financial_transaction_id' => $transaction->id,
                    'message_sent' => $message,
                    'phone' => $this->maskPhoneNumber($phone),
                    'status' => 'sent',
                    'whatsapp_response' => $response,
                    'sent_at' => now()
                ]);

                $duration = round((microtime(true) - $startTime) * 1000, 2);

                Log::info('SendNotificationMessage: Mensagem enviada com sucesso', [
                    'job_id' => $this->job->getJobId(),
                    'rule_id' => $rule->id,
                    'transaction_id' => $transaction->id,
                    'team_id' => $rule->team_id,
                    'duration_ms' => $duration,
                    'attempt' => $this->attempts(),
                    'architecture_version' => 'queue_v1'
                ]);
            } finally {
                // Garantir liberação do lock em qualquer cenário (sucesso, erro, ou return antecipado)
                if ($lock && method_exists($lock, 'release')) {
                    try {
                        $lock->release();
                    } catch (Exception $releaseException) {
                        Log::warning('SendNotificationMessage: Erro ao liberar lock no finally', [
                            'error' => $releaseException->getMessage(),
                            'customer_id' => $transaction->customer_id ?? null
                        ]);
                    }
                }
            }

        } catch (Exception $e) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);

            Log::error('SendNotificationMessage: Erro ao enviar mensagem', [
                'job_id' => $this->job->getJobId(),
                'rule_id' => $this->ruleId,
                'transaction_id' => $this->transactionId,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
                'max_tries' => $this->tries,
                'duration_ms' => $duration
            ]);

            if ($this->attempts() >= $this->tries) {
                $this->fail($e);
            } else {
                throw $e;
            }
        }
    }

    public function failed(Exception $exception): void
    {
        try {
            $rule = NotificationRule::find($this->ruleId);
            $transaction = FinancialTransaction::find($this->transactionId);

            if ($rule && $transaction) {
                NotificationHistory::create([
                    'team_id' => $rule->team_id,
                    'notification_rule_id' => $rule->id,
                    'customer_id' => $transaction->customer_id,
                    'financial_transaction_id' => $transaction->id,
                    'message_sent' => $rule->message_template ?? '',
                    'phone' => $this->maskPhoneNumber($transaction->customer->phone ?? ''),
                    'status' => 'failed',
                    'error_message' => $exception->getMessage(),
                    'sent_at' => now()
                ]);
            }

            Log::error('SendNotificationMessage: Job falhou após todas as tentativas', [
                'job_id' => $this->job->getJobId(),
                'rule_id' => $this->ruleId,
                'transaction_id' => $this->transactionId,
                'error' => $exception->getMessage(),
                'total_attempts' => $this->attempts()
            ]);

        } catch (Exception $e) {
            Log::error('SendNotificationMessage: Erro ao registrar falha', [
                'error' => $e->getMessage()
            ]);
        }
    }

    private function maskPhoneNumber(string $number): string
    {
        if (strlen($number) <= 4) {
            return str_repeat('*', strlen($number));
        }
        
        return substr($number, 0, 2) . str_repeat('*', strlen($number) - 4) . substr($number, -2);
    }
}
