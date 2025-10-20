<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Models\TeamSubscription;
use App\Services\SubscriptionPaymentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class ProcessMercadoPagoWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;
    public $backoff = [10, 30, 60]; // Retry delays in seconds

    protected $webhookData;
    protected $headers;
    protected $webhookEventId;

    /**
     * Create a new job instance.
     */
    public function __construct(array $webhookData, array $headers = [], ?int $webhookEventId = null)
    {
        $this->webhookData = $webhookData;
        $this->headers = $headers;
        $this->webhookEventId = $webhookEventId;
        $this->onQueue('webhooks'); // Use dedicated queue for webhooks
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('ProcessMercadoPagoWebhook: Iniciando processamento', [
                'webhook_data' => $this->webhookData,
                'webhook_event_id' => $this->webhookEventId,
                'attempt' => $this->attempts()
            ]);

            // Valida se é um webhook válido
            if (!$this->isValidWebhook()) {
                Log::warning('ProcessMercadoPagoWebhook: Webhook inválido', [
                    'data' => $this->webhookData
                ]);
                $this->markWebhookEventAsFailed();
                return;
            }

            // Processa apenas eventos de pagamento
            if (!$this->isPaymentEvent()) {
                Log::info('ProcessMercadoPagoWebhook: Evento não é de pagamento, ignorando');
                $this->markWebhookEventAsProcessed();
                return;
            }

            $paymentId = $this->getPaymentId();
            if (!$paymentId) {
                Log::warning('ProcessMercadoPagoWebhook: ID do pagamento não encontrado');
                $this->markWebhookEventAsFailed();
                return;
            }

            // Busca informações atualizadas do pagamento no MP (usando credenciais do tenant 1)
            $subscriptionPaymentService = new SubscriptionPaymentService();
            $paymentResponse = $subscriptionPaymentService->getPayment($paymentId, 0); // 0 = origem desconhecida no webhook

            if (!$paymentResponse['success']) {
                Log::error('ProcessMercadoPagoWebhook: Erro ao buscar pagamento no MP', [
                    'payment_id' => $paymentId,
                    'error' => $paymentResponse['message']
                ]);
                throw new Exception('Erro ao buscar pagamento no Mercado Pago: ' . $paymentResponse['message']);
            }

            $mpPaymentData = $paymentResponse['data'];
            
            // Atualiza o pagamento local
            $this->updateLocalPayment($paymentId, $mpPaymentData);

            // Marcar webhook event como processado
            $this->markWebhookEventAsProcessed();

            Log::info('ProcessMercadoPagoWebhook: Processamento concluído com sucesso', [
                'payment_id' => $paymentId,
                'status' => $mpPaymentData['status'],
                'webhook_event_id' => $this->webhookEventId
            ]);

        } catch (Exception $e) {
            Log::error('ProcessMercadoPagoWebhook: Erro no processamento', [
                'error' => $e->getMessage(),
                'webhook_data' => $this->webhookData,
                'webhook_event_id' => $this->webhookEventId,
                'attempt' => $this->attempts()
            ]);

            // Marcar webhook event como falho
            $this->markWebhookEventAsFailed();

            // Re-throw para que o job seja reprocessado
            throw $e;
        }
    }

    /**
     * Valida se o webhook é válido
     */
    private function isValidWebhook(): bool
    {
        // Validação básica da estrutura - suportar diferentes formatos
        $hasStandardFormat = isset($this->webhookData['type']) && isset($this->webhookData['data']);
        $hasAlternativeFormat = isset($this->webhookData['topic']) && isset($this->webhookData['resource']);
        
        if (!$hasStandardFormat && !$hasAlternativeFormat) {
            return false;
        }

        return true;
    }

    /**
     * Verifica se é um evento de pagamento
     */
    private function isPaymentEvent(): bool
    {
        // Formato padrão: {"type": "payment", ...}
        if (isset($this->webhookData['type'])) {
            return $this->webhookData['type'] === 'payment';
        }
        
        // Formato alternativo: {"topic": "payment", ...}
        if (isset($this->webhookData['topic'])) {
            return $this->webhookData['topic'] === 'payment';
        }
        
        return false;
    }

    /**
     * Extrai o ID do pagamento do webhook
     */
    private function getPaymentId(): ?string
    {
        // Formato padrão: {"type": "payment", "data": {"id": "123"}}
        if (isset($this->webhookData['data']['id'])) {
            return $this->webhookData['data']['id'];
        }
        
        // Formato alternativo: {"topic": "payment", "resource": "payment/123"}
        if (isset($this->webhookData['resource'])) {
            $resource = $this->webhookData['resource'];
            if (strpos($resource, 'payment/') === 0) {
                return str_replace('payment/', '', $resource);
            }
            return $resource;
        }
        
        return null;
    }

    /**
     * Atualiza o pagamento local com os dados do MP
     */
    private function updateLocalPayment(string $mpPaymentId, array $mpPaymentData): void
    {
        $payment = Payment::query()->where('mp_payment_id', $mpPaymentId)->first();
        
        if (!$payment) {
            Log::warning('ProcessMercadoPagoWebhook: Pagamento local não encontrado', [
                'mp_payment_id' => $mpPaymentId
            ]);
            return;
        }

        $oldStatus = $payment->status;
        $newStatus = $mpPaymentData['status'];

        // Atualiza os dados do pagamento
        $payment->update([
            'status' => $newStatus,
            'mp_status' => $newStatus,
            'mp_status_detail' => $mpPaymentData['status_detail'] ?? null,
            'mp_payment_data' => $mpPaymentData,
            'processed_at' => now()
        ]);

        Log::info('ProcessMercadoPagoWebhook: Pagamento atualizado', [
            'payment_id' => $payment->id,
            'mp_payment_id' => $mpPaymentId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus
        ]);

        // Se o pagamento foi aprovado, ativa a assinatura
        if ($newStatus === 'approved' && $oldStatus !== 'approved') {
            $this->activateSubscription($payment);
        }
        
        // Se o pagamento foi rejeitado/cancelado/expirado, marcar como tal
        if (in_array($newStatus, ['cancelled', 'rejected', 'expired', 'refunded'])) {
            $this->handleFailedPayment($payment, $newStatus);
        }
    }

    /**
     * Ativa a assinatura quando o pagamento é aprovado
     */
    private function activateSubscription(Payment $payment): void
    {
        if (!$payment->team_subscription_id) {
            Log::warning('ProcessMercadoPagoWebhook: Pagamento sem assinatura associada', [
                'payment_id' => $payment->id
            ]);
            return;
        }

        $teamSubscription = TeamSubscription::query()->find($payment->team_subscription_id);
        if (!$teamSubscription) {
            Log::warning('ProcessMercadoPagoWebhook: Assinatura não encontrada', [
                'team_subscription_id' => $payment->team_subscription_id
            ]);
            return;
        }

        // Descobrir qual plano foi realmente pago através da description
        $paidPlanId = $this->extractPlanIdFromPayment($payment);
        if (!$paidPlanId) {
            Log::warning('ProcessMercadoPagoWebhook: Não foi possível determinar o plano pago, mantendo o atual', [
                'payment_id' => $payment->id,
                'description' => $payment->description
            ]);
            $paidPlanId = $teamSubscription->plan_id; // Mantém o plano atual se não conseguir detectar
        }

        // Buscar dados do plano pago para calcular a duração correta
        $paidPlan = \App\Models\SubscriptionPlan::query()->find($paidPlanId);
        $durationDays = $paidPlan ? $paidPlan->duration_days : 30;
        
        $oldStatus = $teamSubscription->status;
        
        // Ativa a assinatura e atualiza para o plano pago
        $teamSubscription->update([
            'status' => 'active',
            'plan_id' => $paidPlanId, // Atualiza para o plano que foi realmente pago
            'starts_at' => now(),
            'ends_at' => now()->addDays($durationDays)
        ]);

        // LIMPEZA DE CACHE: Limpar cache do plano após ativação/conversão
        $planContext = app(\App\Services\PlanContext::class);
        $planContext->clearPlanCache($teamSubscription->team);

        Log::info('ProcessMercadoPagoWebhook: Assinatura ativada', [
            'team_subscription_id' => $teamSubscription->id,
            'team_id' => $teamSubscription->team_id,
            'old_status' => $oldStatus,
            'new_status' => 'active',
            'plan_id' => $teamSubscription->plan_id,
            'starts_at' => $teamSubscription->starts_at,
            'ends_at' => $teamSubscription->ends_at,
            'cache_cleared' => true
        ]);
    }

    /**
     * Extrai o plan_id do pagamento através de múltiplas estratégias
     */
    private function extractPlanIdFromPayment(Payment $payment): ?int
    {
        $planId = null;
        
        // Estratégia 1: Buscar nos metadados do pagamento do MP
        if ($payment->mp_payment_data && is_array($payment->mp_payment_data)) {
            $metadata = $payment->mp_payment_data['metadata'] ?? [];
            if (!empty($metadata['plan_id'])) {
                $planId = (int)$metadata['plan_id'];
                Log::info('ProcessMercadoPagoWebhook: Plan ID extraído dos metadados', [
                    'plan_id' => $planId,
                    'payment_id' => $payment->id
                ]);
            }
        }
        
        // Estratégia 2: Extrair do external_reference (padrões: sub:123:plan:456, plan-123, plan_id=123)
        if (!$planId && !empty($payment->external_reference)) {
            $ref = $payment->external_reference;
            
            // Padrão: sub:123:plan:456
            if (preg_match('/sub:\d+:plan:(\d+)/', $ref, $matches)) {
                $planId = (int)$matches[1];
            }
            // Padrão: plan-123 ou plan_123
            elseif (preg_match('/plan[-_](\d+)/', $ref, $matches)) {
                $planId = (int)$matches[1];
            }
            // Padrão: plan_id=123
            elseif (preg_match('/plan_id=(\d+)/', $ref, $matches)) {
                $planId = (int)$matches[1];
            }
            
            if ($planId) {
                Log::info('ProcessMercadoPagoWebhook: Plan ID extraído do external_reference', [
                    'plan_id' => $planId,
                    'external_reference' => $ref,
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
                    Log::info('ProcessMercadoPagoWebhook: Plan ID extraído da descrição', [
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
                Log::warning('ProcessMercadoPagoWebhook: Plan ID extraído não existe', [
                    'plan_id' => $planId,
                    'payment_id' => $payment->id
                ]);
                return null;
            }
        }
        
        return $planId;
    }

    /**
     * Trata pagamentos que falharam (rejeitados, cancelados, expirados)
     */
    private function handleFailedPayment(Payment $payment, string $status): void
    {
        Log::info('ProcessMercadoPagoWebhook: Tratando pagamento falhado', [
            'payment_id' => $payment->id,
            'mp_payment_id' => $payment->mp_payment_id,
            'status' => $status,
            'team_subscription_id' => $payment->team_subscription_id
        ]);

        // Não alterar assinatura já ativa por conta de pagamento falhado
        if ($payment->team_subscription_id) {
            $teamSubscription = TeamSubscription::query()->find($payment->team_subscription_id);
            if ($teamSubscription && $teamSubscription->status === 'active') {
                Log::info('ProcessMercadoPagoWebhook: Assinatura já ativa, não alterando por pagamento falhado', [
                    'team_subscription_id' => $teamSubscription->id
                ]);
                return;
            }
        }

        // Log do pagamento falhado para auditoria
        Log::warning('ProcessMercadoPagoWebhook: Pagamento falhado - não ativando assinatura', [
            'payment_id' => $payment->id,
            'mp_payment_id' => $payment->mp_payment_id,
            'status' => $status,
            'description' => $payment->description,
            'amount' => $payment->amount
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error('ProcessMercadoPagoWebhook: Job falhou após todas as tentativas', [
            'error' => $exception->getMessage(),
            'webhook_data' => $this->webhookData,
            'webhook_event_id' => $this->webhookEventId,
            'attempts' => $this->attempts()
        ]);
        
        $this->markWebhookEventAsFailed();
    }

    /**
     * Marca webhook event como processado
     */
    private function markWebhookEventAsProcessed(): void
    {
        if (!$this->webhookEventId) {
            return;
        }

        try {
            $webhookEvent = \App\Models\WebhookEvent::find($this->webhookEventId);
            if ($webhookEvent) {
                $webhookEvent->markAsProcessed();
                Log::info('ProcessMercadoPagoWebhook: Webhook event marcado como processado', [
                    'webhook_event_id' => $this->webhookEventId
                ]);
            }
        } catch (\Exception $e) {
            Log::warning('ProcessMercadoPagoWebhook: Erro ao marcar webhook event como processado', [
                'webhook_event_id' => $this->webhookEventId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Marca webhook event como falho
     */
    private function markWebhookEventAsFailed(): void
    {
        if (!$this->webhookEventId) {
            return;
        }

        try {
            $webhookEvent = \App\Models\WebhookEvent::find($this->webhookEventId);
            if ($webhookEvent) {
                $webhookEvent->markAsFailed();
                Log::info('ProcessMercadoPagoWebhook: Webhook event marcado como falho', [
                    'webhook_event_id' => $this->webhookEventId
                ]);
            }
        } catch (\Exception $e) {
            Log::warning('ProcessMercadoPagoWebhook: Erro ao marcar webhook event como falho', [
                'webhook_event_id' => $this->webhookEventId,
                'error' => $e->getMessage()
            ]);
        }
    }
}