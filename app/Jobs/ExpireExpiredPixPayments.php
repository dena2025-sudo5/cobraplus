<?php

namespace App\Jobs;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ExpireExpiredPixPayments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300; // 5 minutos

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('ExpireExpiredPixPayments: Iniciando verificação de PIX expirados');

        // Buscar todos os pagamentos PIX pendentes que expiraram
        $expiredPixPayments = Payment::query()
            ->where('payment_method', 'pix')
            ->where('status', 'pending')
            ->where('expires_at', '<', now())
            ->whereNotNull('expires_at')
            ->get();

        $expiredCount = $expiredPixPayments->count();

        if ($expiredCount === 0) {
            Log::info('ExpireExpiredPixPayments: Nenhum PIX expirado encontrado');
            return;
        }

        Log::info('ExpireExpiredPixPayments: Processando PIX expirados', [
            'count' => $expiredCount
        ]);

        $processedCount = 0;
        foreach ($expiredPixPayments as $payment) {
            try {
                $this->expirePayment($payment);
                $processedCount++;
            } catch (\Exception $e) {
                Log::error('ExpireExpiredPixPayments: Erro ao expirar pagamento', [
                    'payment_id' => $payment->id,
                    'mp_payment_id' => $payment->mp_payment_id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        Log::info('ExpireExpiredPixPayments: Processamento concluído', [
            'total_found' => $expiredCount,
            'processed' => $processedCount
        ]);
    }

    /**
     * Expira um pagamento PIX individual
     */
    private function expirePayment(Payment $payment): void
    {
        $payment->update([
            'status' => 'expired',
            'mp_status' => 'expired',
            'mp_status_detail' => 'expired_by_time',
            'processed_at' => now()
        ]);

        Log::info('ExpireExpiredPixPayments: PIX expirado', [
            'payment_id' => $payment->id,
            'mp_payment_id' => $payment->mp_payment_id,
            'team_id' => $payment->team_id,
            'amount' => $payment->amount,
            'expires_at' => $payment->expires_at,
            'description' => $payment->description
        ]);

        // Notificar sobre expiração (opcional - para implementar depois)
        // $this->notifyPaymentExpired($payment);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Exception $exception): void
    {
        Log::error('ExpireExpiredPixPayments: Job falhou', [
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}