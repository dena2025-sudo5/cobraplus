<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\SubscriptionPaymentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class CheckPendingPayments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300; // 5 minutes
    public $backoff = [30, 60, 120]; // Retry delays in seconds

    protected int $lookbackDays;
    protected array $statusesToCheck;

    /**
     * Create a new job instance.
     */
    public function __construct(int $lookbackDays = 3, array $statusesToCheck = ['pending', 'in_process', 'expired'])
    {
        $this->lookbackDays = $lookbackDays;
        $this->statusesToCheck = $statusesToCheck;
        $this->onQueue('payments'); // Use dedicated queue for payment checks
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('CheckPendingPayments: Iniciando verificação de pagamentos expandida', [
                'lookback_days' => $this->lookbackDays,
                'statuses_to_check' => $this->statusesToCheck
            ]);

            $subscriptionPaymentService = new SubscriptionPaymentService();
            
            if (!$subscriptionPaymentService->isConfigured()) {
                Log::warning('CheckPendingPayments: Mercado Pago não configurado para tenant administrador, pulando verificação');
                return;
            }

            // Busca pagamentos com status especificados no período configurável
            $paymentsToCheck = Payment::query()->whereIn('status', $this->statusesToCheck)
                ->where('created_at', '>=', Carbon::now()->subDays($this->lookbackDays))
                ->whereNotNull('mp_payment_id')
                ->get();

            if ($paymentsToCheck->isEmpty()) {
                Log::info('CheckPendingPayments: Nenhum pagamento encontrado para verificação', [
                    'lookback_days' => $this->lookbackDays,
                    'statuses' => $this->statusesToCheck
                ]);
                return;
            }

            Log::info('CheckPendingPayments: Verificando pagamentos encontrados', [
                'total_payments' => $paymentsToCheck->count(),
                'statuses' => $this->statusesToCheck,
                'lookback_days' => $this->lookbackDays
            ]);

            $updatedCount = 0;
            $approvedCount = 0;
            $rejectedCount = 0;
            $expiredCount = 0;

            foreach ($paymentsToCheck as $payment) {
                try {
                    $originalStatus = $payment->status;
                    
                    $this->checkPaymentStatus($payment, $subscriptionPaymentService);
                    
                    // Recarrega o payment para pegar o status atualizado
                    $payment->refresh();
                    
                    // Conta atualizações apenas se o status mudou
                    if ($payment->status !== $originalStatus) {
                        $updatedCount++;
                        
                        switch ($payment->status) {
                            case 'approved':
                                $approvedCount++;
                                break;
                            case 'rejected':
                            case 'cancelled':
                                $rejectedCount++;
                                break;
                            case 'expired':
                                $expiredCount++;
                                break;
                        }
                    }
                    
                    // Pausa progressiva baseada na quantidade de pagamentos para não sobrecarregar a API
                    $delay = min(500000, 100000 * $paymentsToCheck->count() / 100); // 0.1s to 0.5s
                    usleep($delay);
                    
                } catch (Exception $e) {
                    Log::error('CheckPendingPayments: Erro ao verificar pagamento', [
                        'payment_id' => $payment->id,
                        'mp_payment_id' => $payment->mp_payment_id,
                        'original_status' => $originalStatus ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
                    continue;
                }
            }

            Log::info('CheckPendingPayments: Verificação expandida concluída', [
                'total_checked' => $paymentsToCheck->count(),
                'statuses_checked' => $this->statusesToCheck,
                'lookback_days' => $this->lookbackDays,
                'updated' => $updatedCount,
                'approved' => $approvedCount,
                'rejected' => $rejectedCount,
                'expired' => $expiredCount
            ]);

        } catch (Exception $e) {
            Log::error('CheckPendingPayments: Erro geral na verificação', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Verifica o status de um pagamento específico
     */
    private function checkPaymentStatus(Payment $payment, SubscriptionPaymentService $subscriptionPaymentService): void
    {
        // Para pagamentos expirados localmente, sempre verifica no MP antes de pular
        $isLocallyExpired = $payment->expires_at && Carbon::now()->isAfter($payment->expires_at);
        
        // Se está pending e expirou localmente, marca como expirado e depois verifica MP
        if ($payment->status === 'pending' && $isLocallyExpired) {
            $this->markPaymentAsExpired($payment);
        }

        // Sempre busca status atualizado no Mercado Pago (especialmente importante para expirados)
        // Pagamentos podem ser aprovados no MP mesmo depois de expirarem localmente
        $response = $subscriptionPaymentService->getPayment($payment->mp_payment_id, $payment->team_id);
        
        if (!$response['success']) {
            Log::warning('CheckPendingPayments: Erro ao buscar pagamento no MP', [
                'payment_id' => $payment->id,
                'mp_payment_id' => $payment->mp_payment_id,
                'error' => $response['message']
            ]);
            return;
        }

        $mpPaymentData = $response['data'];
        $newStatus = $mpPaymentData['status'];
        $oldStatus = $payment->status;

        // Lógica especial para pagamentos expirados que foram aprovados no MP
        $wasLocallyExpired = $oldStatus === 'expired';
        $isApprovedOnMP = $newStatus === 'approved';
        
        if ($wasLocallyExpired && $isApprovedOnMP) {
            Log::warning('CheckPendingPayments: Pagamento expirado localmente mas aprovado no MP - reativando', [
                'payment_id' => $payment->id,
                'mp_payment_id' => $payment->mp_payment_id,
                'local_status' => $oldStatus,
                'mp_status' => $newStatus,
                'locally_expired' => $isLocallyExpired
            ]);
        }

        // Atualiza se o status mudou OU se foi aprovado no MP (mesmo estando expirado localmente)
        if ($newStatus !== $oldStatus || ($wasLocallyExpired && $isApprovedOnMP)) {
            $payment->update([
                'status' => $newStatus,
                'mp_status' => $newStatus,
                'mp_status_detail' => $mpPaymentData['status_detail'] ?? null,
                'mp_payment_data' => $mpPaymentData,
                'processed_at' => now()
            ]);

            Log::info('CheckPendingPayments: Status do pagamento atualizado', [
                'payment_id' => $payment->id,
                'mp_payment_id' => $payment->mp_payment_id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'was_locally_expired' => $wasLocallyExpired,
                'recovered_from_expiry' => $wasLocallyExpired && $isApprovedOnMP
            ]);

            // Se aprovado, ativa a assinatura (especialmente importante para pagamentos recuperados)
            if ($newStatus === 'approved') {
                $this->activateSubscription($payment);
            }
        }
    }

    /**
     * Marca um pagamento como expirado
     */
    private function markPaymentAsExpired(Payment $payment): void
    {
        $payment->update([
            'status' => 'expired',
            'mp_status' => 'expired',
            'mp_status_detail' => 'expired_by_timeout',
            'processed_at' => now()
        ]);

        Log::info('CheckPendingPayments: Pagamento marcado como expirado', [
            'payment_id' => $payment->id,
            'mp_payment_id' => $payment->mp_payment_id,
            'expires_at' => $payment->expires_at
        ]);
    }

    /**
     * Ativa a assinatura quando o pagamento é aprovado
     */
    private function activateSubscription(Payment $payment): void
    {
        if (!$payment->team_subscription_id) {
            return;
        }

        $teamSubscription = $payment->teamSubscription;
        if (!$teamSubscription) {
            return;
        }

        // Ativa a assinatura apenas se ainda não estiver ativa
        if ($teamSubscription->status !== 'active') {
            $teamSubscription->update([
                'status' => 'active',
                'activated_at' => now(),
                'expires_at' => now()->addDays(30) // Fallback padrão de 30 dias
            ]);

            Log::info('CheckPendingPayments: Assinatura ativada', [
                'team_subscription_id' => $teamSubscription->id,
                'team_id' => $teamSubscription->team_id,
                'plan_id' => $teamSubscription->subscription_plan_id
            ]);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error('CheckPendingPayments: Job falhou após todas as tentativas', [
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}