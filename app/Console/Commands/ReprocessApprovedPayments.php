<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Models\TeamSubscription;
use App\Services\SubscriptionPaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReprocessApprovedPayments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:reprocess-approved 
                            {--payment-id= : Reprocess specific payment ID}
                            {--dry-run : Show what would be processed without actually processing}
                            {--report : Generate report of approved payments with inactive subscriptions}
                            {--days=7 : Only process payments from last X days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reprocessa pagamentos PIX aprovados que não ativaram planos por falha de webhook ou gera relatório';

    protected SubscriptionPaymentService $subscriptionPaymentService;

    public function __construct(SubscriptionPaymentService $subscriptionPaymentService)
    {
        parent::__construct();
        $this->subscriptionPaymentService = $subscriptionPaymentService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $paymentId = $this->option('payment-id');
        $dryRun = $this->option('dry-run');
        $report = $this->option('report');
        $days = (int) $this->option('days');

        // Se flag --report está ativa, gera relatório ao invés de reprocessar
        if ($report) {
            $this->info('📊 Gerando relatório de pagamentos aprovados com assinaturas inativas...');
            return $this->generateReport($days);
        }

        $this->info('🔄 Iniciando reprocessamento de pagamentos PIX aprovados...');

        if ($dryRun) {
            $this->warn('⚠️  Modo DRY-RUN ativo - nenhuma alteração será feita');
        }

        try {
            if ($paymentId) {
                return $this->reprocessSpecificPayment($paymentId, $dryRun);
            } else {
                return $this->reprocessPendingPayments($days, $dryRun);
            }
        } catch (\Exception $e) {
            $this->error('❌ Erro no reprocessamento: ' . $e->getMessage());
            Log::error('ReprocessApprovedPayments: Erro na execução', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return self::FAILURE;
        }
    }

    /**
     * Reprocessa um pagamento específico
     */
    private function reprocessSpecificPayment(string $paymentId, bool $dryRun): int
    {
        $this->info("🎯 Buscando pagamento específico: {$paymentId}");

        // Buscar pagamento local (pode não existir se webhook falhou completamente)
        $payment = Payment::where('mp_payment_id', $paymentId)->first();
        
        if ($payment) {
            $this->info("✅ Pagamento encontrado localmente: ID {$payment->id}");
            return $this->processPayment($payment, $dryRun);
        }

        $this->warn("⚠️  Pagamento não encontrado localmente, consultando Mercado Pago...");
        
        // Consultar diretamente no Mercado Pago
        $response = $this->subscriptionPaymentService->getPayment($paymentId, 0);
        
        if (!$response['success']) {
            $this->error("❌ Erro ao consultar pagamento no Mercado Pago: {$response['message']}");
            return self::FAILURE;
        }

        $mpPaymentData = $response['data'];
        
        if ($mpPaymentData['status'] !== 'approved') {
            $this->warn("⚠️  Pagamento não está aprovado (status: {$mpPaymentData['status']})");
            return self::SUCCESS;
        }

        $this->error("❌ Pagamento aprovado no MP mas não existe localmente - requer intervenção manual");
        $this->line("   Use o comando: php artisan payments:sync-from-mp --payment-id={$paymentId}");
        
        return self::FAILURE;
    }

    /**
     * Reprocessa pagamentos pendentes dos últimos X dias
     */
    private function reprocessPendingPayments(int $days, bool $dryRun): int
    {
        $this->info("📅 Buscando pagamentos PIX dos últimos {$days} dias...");

        // Buscar pagamentos PIX pendentes ou processados sem ativação
        $payments = Payment::where('payment_method', 'pix')
            ->where('created_at', '>=', now()->subDays($days))
            ->whereIn('status', ['pending', 'in_process'])
            ->whereHas('teamSubscription', function($query) {
                $query->whereIn('status', ['pending', 'inactive']);
            })
            ->with('teamSubscription.subscriptionPlan')
            ->get();

        if ($payments->isEmpty()) {
            $this->info('ℹ️  Nenhum pagamento PIX pendente encontrado');
            return self::SUCCESS;
        }

        $this->info("📋 Encontrados {$payments->count()} pagamentos para verificar");

        $processed = 0;
        $activated = 0;
        $errors = 0;

        foreach ($payments as $payment) {
            $result = $this->processPayment($payment, $dryRun);
            
            if ($result === 1) { // Ativado
                $activated++;
            } elseif ($result === 0) { // Processado mas não ativado
                $processed++;
            } else {
                $errors++;
            }
        }

        $this->info("✅ Processamento concluído:");
        $this->line("   • Planos ativados: {$activated}");
        $this->line("   • Pagamentos processados: {$processed}");
        $this->line("   • Erros encontrados: {$errors}");

        return self::SUCCESS;
    }

    /**
     * Processa um pagamento individual
     */
    private function processPayment(Payment $payment, bool $dryRun): int
    {
        $this->line("🔍 Verificando pagamento {$payment->mp_payment_id}...");

        // Consultar status atual no Mercado Pago
        $response = $this->subscriptionPaymentService->getPayment($payment->mp_payment_id, $payment->team_id);
        
        if (!$response['success']) {
            $this->error("   ❌ Erro ao consultar MP: {$response['message']}");
            return -1;
        }

        $mpPaymentData = $response['data'];
        $oldStatus = $payment->status;
        $newStatus = $mpPaymentData['status'];

        $this->line("   Status: {$oldStatus} → {$newStatus}");

        // Se não mudou para aprovado, não fazer nada
        if ($newStatus !== 'approved') {
            $this->line("   ⏸️  Pagamento não aprovado ainda");
            return 0;
        }

        // Se já estava aprovado, verificar se plano já foi ativado
        if ($oldStatus === 'approved') {
            $teamSubscription = $payment->teamSubscription;
            if ($teamSubscription && $teamSubscription->status === 'active') {
                $this->line("   ✅ Plano já está ativo");
                return 0;
            }
        }

        if ($dryRun) {
            $this->warn("   🔄 [DRY-RUN] Atualizaria pagamento e ativaria plano");
            return 1;
        }

        // Atualizar pagamento
        $payment->update([
            'status' => $newStatus,
            'mp_status' => $newStatus,
            'mp_status_detail' => $mpPaymentData['status_detail'] ?? null,
            'mp_payment_data' => $mpPaymentData,
            'processed_at' => now()
        ]);

        $this->line("   ✅ Pagamento atualizado para: {$newStatus}");

        // Ativar assinatura se aprovado
        if ($newStatus === 'approved' && $oldStatus !== 'approved') {
            return $this->activateSubscription($payment);
        }

        return 0;
    }

    /**
     * Ativa a assinatura quando o pagamento é aprovado
     */
    private function activateSubscription(Payment $payment): int
    {
        if (!$payment->team_subscription_id) {
            $this->warn("   ⚠️  Pagamento sem assinatura associada");
            return 0;
        }

        $teamSubscription = TeamSubscription::find($payment->team_subscription_id);
        if (!$teamSubscription) {
            $this->error("   ❌ Assinatura não encontrada: {$payment->team_subscription_id}");
            return -1;
        }

        if ($teamSubscription->status === 'active') {
            $this->line("   ✅ Assinatura já está ativa");
            return 0;
        }

        // Ativar a assinatura
        $teamSubscription->update([
            'status' => 'active',
            'activated_at' => now(),
            'expires_at' => now()->addDays(30) // Fallback padrão de 30 dias
        ]);

        $this->info("   🎉 Plano ativado com sucesso!");
        $this->line("      • Team ID: {$teamSubscription->team_id}");
        $this->line("      • Plan ID: {$teamSubscription->subscription_plan_id}");
        $this->line("      • Expira em: {$teamSubscription->expires_at->format('d/m/Y')}");

        Log::info('ReprocessApprovedPayments: Assinatura ativada', [
            'payment_id' => $payment->id,
            'mp_payment_id' => $payment->mp_payment_id,
            'team_subscription_id' => $teamSubscription->id,
            'team_id' => $teamSubscription->team_id,
            'plan_id' => $teamSubscription->subscription_plan_id,
            'expires_at' => $teamSubscription->expires_at->toISOString()
        ]);

        return 1;
    }

    /**
     * Gera relatório de pagamentos aprovados no MP mas com assinaturas inativas
     */
    private function generateReport(int $days): int
    {
        try {
            $this->info("📋 Buscando pagamentos aprovados nos últimos {$days} dias...");
            
            // Buscar todos os pagamentos aprovados no período
            $approvedPayments = Payment::where('status', 'approved')
                ->where('created_at', '>=', now()->subDays($days))
                ->whereNotNull('mp_payment_id')
                ->with(['team', 'teamSubscription'])
                ->orderBy('created_at', 'desc')
                ->get();

            if ($approvedPayments->isEmpty()) {
                $this->info("✅ Nenhum pagamento aprovado encontrado nos últimos {$days} dias");
                return self::SUCCESS;
            }

            $this->info("📊 Encontrados {$approvedPayments->count()} pagamentos aprovados");
            $this->newLine();

            $problemPayments = [];
            $verifiedCount = 0;
            $mpErrorCount = 0;
            
            // Análise detalhada de cada pagamento
            foreach ($approvedPayments as $payment) {
                $verifiedCount++;
                
                // Verificar status no MP
                $mpResponse = $this->subscriptionPaymentService->getPayment($payment->mp_payment_id, $payment->team_id ?? 0);
                
                if (!$mpResponse['success']) {
                    $mpErrorCount++;
                    $this->warn("⚠️  Erro ao consultar MP para pagamento {$payment->mp_payment_id}: {$mpResponse['message']}");
                    continue;
                }

                $mpData = $mpResponse['data'];
                $mpStatus = $mpData['status'];
                
                // Verificar se realmente está aprovado no MP
                if ($mpStatus !== 'approved') {
                    $this->line("🔄 Pagamento {$payment->mp_payment_id}: MP={$mpStatus}, Local=approved (divergência)");
                    continue;
                }

                // Verificar estado da assinatura
                $subscription = $payment->teamSubscription;
                $hasActivePlan = $subscription && $subscription->status === 'active';
                
                if (!$hasActivePlan) {
                    $problemPayments[] = [
                        'payment' => $payment,
                        'mp_data' => $mpData,
                        'subscription' => $subscription
                    ];
                }
                
                // Pequena pausa para não sobrecarregar a API
                usleep(200000); // 0.2 seconds
            }

            // Relatório final
            $this->newLine();
            $this->info("📈 RELATÓRIO FINAL:");
            $this->line("• Total de pagamentos verificados: {$verifiedCount}");
            $this->line("• Erros na consulta MP: {$mpErrorCount}");
            $this->line("• Pagamentos problemáticos: " . count($problemPayments));
            
            if (!empty($problemPayments)) {
                $this->newLine();
                $this->error("❌ PAGAMENTOS APROVADOS NO MP MAS COM PROBLEMAS DE ASSINATURA:");
                $this->newLine();
                
                $headers = ['MP ID', 'Local ID', 'Valor', 'Data', 'Team', 'Status Assinatura', 'Problema'];
                $rows = [];
                
                foreach ($problemPayments as $item) {
                    $payment = $item['payment'];
                    $mpData = $item['mp_data'];
                    $subscription = $item['subscription'];
                    
                    $problem = 'Assinatura não encontrada';
                    if ($subscription) {
                        $problem = "Status: {$subscription->status}";
                    }
                    
                    $rows[] = [
                        $payment->mp_payment_id,
                        $payment->id,
                        'R$ ' . number_format($mpData['transaction_amount'] ?? $payment->amount, 2, ',', '.'),
                        $payment->created_at->format('d/m/Y H:i'),
                        $payment->team_id ?? 'N/A',
                        $subscription ? $subscription->status : 'N/A',
                        $problem
                    ];
                }
                
                $this->table($headers, $rows);
                
                $this->newLine();
                $this->info("💡 Para reprocessar todos os problemas encontrados, execute:");
                $this->line("php artisan payments:reprocess-approved --days={$days}");
            } else {
                $this->info("✅ Todos os pagamentos aprovados têm assinaturas ativas!");
            }

            return self::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error("❌ Erro ao gerar relatório: {$e->getMessage()}");
            Log::error('ReprocessApprovedPayments: Erro no relatório', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return self::FAILURE;
        }
    }
}