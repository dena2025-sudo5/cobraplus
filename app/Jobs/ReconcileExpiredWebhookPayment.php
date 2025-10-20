<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\SubscriptionPaymentService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ReconcileExpiredWebhookPayment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 120;
    public $backoff = [30, 60, 120];

    protected string $paymentId;
    protected array $webhookData;

    /**
     * Create a new job instance.
     */
    public function __construct(string $paymentId, array $webhookData = [])
    {
        $this->paymentId = $paymentId;
        $this->webhookData = $webhookData;
        $this->onQueue('webhooks');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('ReconcileExpiredWebhookPayment: Iniciando reconciliação', [
                'payment_id' => $this->paymentId,
                'attempt' => $this->attempts()
            ]);

            $subscriptionPaymentService = new SubscriptionPaymentService();
            
            if (!$subscriptionPaymentService->isConfigured()) {
                Log::warning('ReconcileExpiredWebhookPayment: Serviço não configurado, pulando reconciliação');
                return;
            }

            // Buscar informações atualizadas do pagamento no MP
            $paymentResponse = $subscriptionPaymentService->getPayment($this->paymentId, 0);

            if (!$paymentResponse['success']) {
                Log::error('ReconcileExpiredWebhookPayment: Erro ao buscar pagamento no MP', [
                    'payment_id' => $this->paymentId,
                    'error' => $paymentResponse['message']
                ]);
                throw new Exception('Erro ao buscar pagamento no Mercado Pago: ' . $paymentResponse['message']);
            }

            $mpPaymentData = $paymentResponse['data'];
            
            Log::info('ReconcileExpiredWebhookPayment: Status do pagamento no MP', [
                'payment_id' => $this->paymentId,
                'mp_status' => $mpPaymentData['status'],
                'mp_status_detail' => $mpPaymentData['status_detail'] ?? null
            ]);

            // Buscar pagamento local
            $payment = \App\Models\Payment::where('mp_payment_id', $this->paymentId)->first();

            if (!$payment) {
                Log::warning('ReconcileExpiredWebhookPayment: Pagamento não encontrado localmente', [
                    'payment_id' => $this->paymentId
                ]);
                return;
            }

            // Atualizar o pagamento local
            $this->updateLocalPayment($payment, $mpPaymentData);

            Log::info('ReconcileExpiredWebhookPayment: Reconciliação concluída', [
                'payment_id' => $this->paymentId,
                'local_payment_id' => $payment->id,
                'status_updated' => true
            ]);

        } catch (Exception $e) {
            Log::error('ReconcileExpiredWebhookPayment: Erro na reconciliação', [
                'payment_id' => $this->paymentId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            throw $e;
        }
    }

    /**
     * Atualiza o pagamento local com dados do MP
     */
    private function updateLocalPayment(Payment $payment, array $mpPaymentData): void
    {
        $oldStatus = $payment->status;
        $newStatus = $mpPaymentData['status'];

        Log::info('ReconcileExpiredWebhookPayment: Atualizando pagamento local', [
            'payment_id' => $payment->id,
            'mp_payment_id' => $this->paymentId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus
        ]);

        // Atualizar dados básicos do pagamento
        $payment->update([
            'status' => $newStatus,
            'mp_status' => $newStatus,
            'mp_status_detail' => $mpPaymentData['status_detail'] ?? null,
            'mp_payment_data' => $mpPaymentData,
            'processed_at' => now()
        ]);

        // Se foi aprovado e antes não estava aprovado, ativar assinatura
        if ($newStatus === 'approved' && $oldStatus !== 'approved') {
            $this->activateSubscriptionIfNeeded($payment);
        }
    }

    /**
     * Ativa a assinatura se necessário
     */
    private function activateSubscriptionIfNeeded(Payment $payment): void
    {
        if (!$payment->team_subscription_id) {
            Log::warning('ReconcileExpiredWebhookPayment: Pagamento sem assinatura associada', [
                'payment_id' => $payment->id
            ]);
            return;
        }

        $teamSubscription = $payment->teamSubscription;
        if (!$teamSubscription) {
            Log::error('ReconcileExpiredWebhookPayment: Assinatura não encontrada', [
                'payment_id' => $payment->id,
                'team_subscription_id' => $payment->team_subscription_id
            ]);
            return;
        }

        // Descobrir qual plano foi realmente pago através da description
        $paidPlanId = $this->extractPlanIdFromPayment($payment);
        if (!$paidPlanId) {
            Log::warning('ReconcileExpiredWebhookPayment: Não foi possível determinar o plano pago, mantendo o atual', [
                'payment_id' => $payment->id,
                'description' => $payment->description
            ]);
            $paidPlanId = $teamSubscription->plan_id; // Mantém o plano atual se não conseguir detectar
        }

        // Buscar dados do plano pago para calcular a duração correta
        $paidPlan = \App\Models\SubscriptionPlan::query()->find($paidPlanId);
        $durationDays = 30; // Fallback padrão

        // Ativar a assinatura e atualizar para o plano pago
        $teamSubscription->update([
            'status' => 'active',
            'plan_id' => $paidPlanId, // Atualiza para o plano que foi realmente pago
            'activated_at' => now(),
            'expires_at' => now()->addDays($durationDays)
        ]);

        Log::info('ReconcileExpiredWebhookPayment: Assinatura ativada com sucesso', [
            'payment_id' => $payment->id,
            'team_subscription_id' => $teamSubscription->id,
            'team_id' => $teamSubscription->team_id,
            'plan_id' => $teamSubscription->plan_id,
            'expires_at' => $teamSubscription->expires_at ? $teamSubscription->expires_at->toISOString() : 'Not set'
        ]);
    }

    /**
     * Extrai o plan_id do pagamento através de diferentes estratégias
     */
    private function extractPlanIdFromPayment(Payment $payment): ?int
    {
        $planId = null;
        
        // Estratégia 1: Metadados do pagamento (priority)
        if (!empty($payment->mp_payment_data)) {
            $metadata = $payment->mp_payment_data['metadata'] ?? [];
            if (!empty($metadata['plan_id'])) {
                $planId = (int) $metadata['plan_id'];
                Log::info('ReconcileExpiredWebhookPayment: Plan ID extraído dos metadados', [
                    'plan_id' => $planId,
                    'payment_id' => $payment->id
                ]);
            }
        }
        
        // Estratégia 2: External reference
        if (!$planId && !empty($payment->external_reference)) {
            if (preg_match('/plan_(\d+)/', $payment->external_reference, $matches)) {
                $planId = (int) $matches[1];
                Log::info('ReconcileExpiredWebhookPayment: Plan ID extraído do external_reference', [
                    'plan_id' => $planId,
                    'external_reference' => $payment->external_reference,
                    'payment_id' => $payment->id
                ]);
            }
        }
        
        // Estratégia 3: Extrair da description (padrão: "Assinatura Básico - Nome...")
        if (!$planId && !empty($payment->description)) {
            if (preg_match('/Assinatura\s+([^\s\-]+)/iu', $payment->description, $matches)) {
                $planName = $matches[1];
                $plan = \App\Models\SubscriptionPlan::query()->where('name', $planName)->first();
                if ($plan) {
                    $planId = $plan->id;
                    Log::info('ReconcileExpiredWebhookPayment: Plan ID extraído da descrição', [
                        'plan_id' => $planId,
                        'plan_name' => $planName,
                        'payment_id' => $payment->id
                    ]);
                }
            }
        }
        
        // Validar se o plano existe
        if ($planId) {
            $exists = \App\Models\SubscriptionPlan::query()->find($planId);
            if (!$exists) {
                Log::warning('ReconcileExpiredWebhookPayment: Plan ID extraído não existe', [
                    'plan_id' => $planId,
                    'payment_id' => $payment->id
                ]);
                return null;
            }
        }
        
        return $planId;
    }
}