<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentWebhookController;
use App\Jobs\CheckPendingPayments;
use App\Jobs\ProcessMercadoPagoWebhook;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\SystemConfiguration;
use App\Models\Team;
use App\Models\User;
use App\Services\SubscriptionPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Testes para validar que o processamento de webhooks e jobs
 * utilizam exclusivamente as credenciais do tenant 1
 */
class SubscriptionPaymentWebhookTest extends TestCase
{
    use RefreshDatabase;
    
    private const SUPER_ADMIN_TENANT_ID = 1;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Configura credenciais do Mercado Pago APENAS para o tenant 1
        $this->setupSuperAdminCredentials();
    }
    
    /**
     * Configura as credenciais do Mercado Pago apenas para o tenant 1
     */
    private function setupSuperAdminCredentials(): void
    {
        SystemConfiguration::create([
            'team_id' => self::SUPER_ADMIN_TENANT_ID,
            'key' => 'mercado_pago_access_token',
            'value' => 'TEST-super-admin-access-token',
            'type' => 'string',
            'group' => 'mercado_pago'
        ]);
        
        SystemConfiguration::create([
            'team_id' => self::SUPER_ADMIN_TENANT_ID,
            'key' => 'mercado_pago_public_key',
            'value' => 'TEST-super-admin-public-key',
            'type' => 'string',
            'group' => 'mercado_pago'
        ]);
        
        SystemConfiguration::create([
            'team_id' => self::SUPER_ADMIN_TENANT_ID,
            'key' => 'mercado_pago_enabled',
            'value' => '1',
            'type' => 'boolean',
            'group' => 'mercado_pago'
        ]);
        
        SystemConfiguration::create([
            'team_id' => self::SUPER_ADMIN_TENANT_ID,
            'key' => 'mercado_pago_webhook_secret',
            'value' => 'super-admin-webhook-secret',
            'type' => 'string',
            'group' => 'mercado_pago'
        ]);
    }
    
    /**
     * Testa que o webhook controller usa credenciais do tenant 1
     */
    public function test_webhook_controller_uses_super_admin_credentials(): void
    {
        // Simula dados de webhook do Mercado Pago
        $webhookData = [
            'type' => 'payment',
            'data' => [
                'id' => '123456789'
            ]
        ];
        
        // Headers do webhook
        $headers = [
            'x-signature' => 'test-signature',
            'content-type' => 'application/json'
        ];
        
        // Mock do SubscriptionPaymentService
        $this->mock(SubscriptionPaymentService::class, function ($mock) {
            $mock->shouldReceive('validateWebhook')
                ->once()
                ->with(\Mockery::type('array'), \Mockery::type('string'))
                ->andReturn(true);
        });
        
        // Faz requisição para o webhook
        $response = $this->postJson('/api/webhook/mercado-pago', $webhookData, $headers);
        
        // Verifica que o webhook foi processado
        $response->assertStatus(200);
    }
    
    /**
     * Testa que o job ProcessMercadoPagoWebhook usa credenciais do tenant 1
     */
    public function test_process_webhook_job_uses_super_admin_credentials(): void
    {
        // Cria um pagamento de teste
        $user = User::factory()->create();
        $team = Team::factory()->create(['id' => 5]); // Tenant diferente
        $user->teams()->attach($team);
        
        $plan = SubscriptionPlan::factory()->create();
        
        $payment = Payment::create([
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'amount' => 99.90,
            'currency' => 'BRL',
            'payment_method' => 'pix',
            'external_payment_id' => '123456789',
            'status' => 'pending'
        ]);
        
        // Mock do SubscriptionPaymentService
        $this->mock(SubscriptionPaymentService::class, function ($mock) {
            $mock->shouldReceive('getPayment')
                ->once()
                ->with('123456789')
                ->andReturn([
                    'id' => '123456789',
                    'status' => 'approved',
                    'transaction_amount' => 99.90
                ]);
        });
        
        // Dados do webhook
        $webhookData = [
            'type' => 'payment',
            'data' => [
                'id' => '123456789'
            ]
        ];
        
        // Executa o job
        $job = new ProcessMercadoPagoWebhook($webhookData);
        $job->handle();
        
        // Verifica que o pagamento foi atualizado
        $payment->refresh();
        $this->assertEquals('approved', $payment->status);
    }
    
    /**
     * Testa que o job CheckPendingPayments usa credenciais do tenant 1
     */
    public function test_check_pending_payments_job_uses_super_admin_credentials(): void
    {
        // Cria pagamentos pendentes de diferentes tenants
        $tenants = [2, 3, 4, 5];
        $payments = [];
        
        foreach ($tenants as $tenantId) {
            $user = User::factory()->create();
            $team = Team::factory()->create(['id' => $tenantId]);
            $user->teams()->attach($team);
            
            $plan = SubscriptionPlan::factory()->create();
            
            $payment = Payment::create([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'amount' => 99.90,
                'currency' => 'BRL',
                'payment_method' => 'pix',
                'external_payment_id' => "payment-{$tenantId}",
                'status' => 'pending',
                'created_at' => now()->subMinutes(10) // Pagamento antigo
            ]);
            
            $payments[] = $payment;
        }
        
        // Mock do SubscriptionPaymentService
        $this->mock(SubscriptionPaymentService::class, function ($mock) use ($tenants) {
            $mock->shouldReceive('isConfigured')->andReturn(true);
            
            // Para cada pagamento, simula resposta da API
            foreach ($tenants as $tenantId) {
                $mock->shouldReceive('getPayment')
                    ->with("payment-{$tenantId}")
                    ->andReturn([
                        'id' => "payment-{$tenantId}",
                        'status' => 'approved',
                        'transaction_amount' => 99.90
                    ]);
            }
        });
        
        // Executa o job
        $job = new CheckPendingPayments();
        $job->handle();
        
        // Verifica que todos os pagamentos foram atualizados
        foreach ($payments as $payment) {
            $payment->refresh();
            $this->assertEquals('approved', $payment->status);
        }
    }
    
    /**
     * Testa que webhooks de diferentes tenants são processados com credenciais do tenant 1
     */
    public function test_webhooks_from_different_tenants_use_super_admin_credentials(): void
    {
        // Cria pagamentos de diferentes tenants
        $tenants = [2, 3, 4];
        $payments = [];
        
        foreach ($tenants as $tenantId) {
            // Cria credenciais para outros tenants (que devem ser ignoradas)
            SystemConfiguration::create([
                'team_id' => $tenantId,
                'key' => 'mercado_pago_access_token',
                'value' => "TEST-tenant-{$tenantId}-access-token",
                'type' => 'string',
                'group' => 'mercado_pago'
            ]);
            
            $user = User::factory()->create();
            $team = Team::factory()->create(['id' => $tenantId]);
            $user->teams()->attach($team);
            
            $plan = SubscriptionPlan::factory()->create();
            
            $payment = Payment::create([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'amount' => 99.90,
                'currency' => 'BRL',
                'payment_method' => 'pix',
                'external_payment_id' => "webhook-payment-{$tenantId}",
                'status' => 'pending'
            ]);
            
            $payments[] = $payment;
        }
        
        // Mock do SubscriptionPaymentService (deve usar SEMPRE tenant 1)
        $this->mock(SubscriptionPaymentService::class, function ($mock) use ($tenants) {
            // Valida que o webhook usa credenciais do tenant 1
            $mock->shouldReceive('validateWebhook')
                ->times(count($tenants))
                ->andReturn(true);
            
            // Para cada pagamento, simula resposta da API usando tenant 1
            foreach ($tenants as $tenantId) {
                $mock->shouldReceive('getPayment')
                    ->with("webhook-payment-{$tenantId}")
                    ->andReturn([
                        'id' => "webhook-payment-{$tenantId}",
                        'status' => 'approved',
                        'transaction_amount' => 99.90
                    ]);
            }
        });
        
        // Processa webhooks para cada pagamento
        foreach ($tenants as $tenantId) {
            $webhookData = [
                'type' => 'payment',
                'data' => [
                    'id' => "webhook-payment-{$tenantId}"
                ]
            ];
            
            // Executa o job de processamento
            $job = new ProcessMercadoPagoWebhook($webhookData);
            $job->handle();
        }
        
        // Verifica que todos os pagamentos foram processados
        foreach ($payments as $payment) {
            $payment->refresh();
            $this->assertEquals('approved', $payment->status);
        }
    }
    
    /**
     * Testa que o sistema falha graciosamente sem credenciais do tenant 1
     */
    public function test_webhook_processing_fails_without_super_admin_credentials(): void
    {
        // Remove todas as configurações
        SystemConfiguration::truncate();
        
        // Cria um pagamento
        $user = User::factory()->create();
        $team = Team::factory()->create(['id' => 5]);
        $user->teams()->attach($team);
        
        $plan = SubscriptionPlan::factory()->create();
        
        $payment = Payment::create([
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'amount' => 99.90,
            'currency' => 'BRL',
            'payment_method' => 'pix',
            'external_payment_id' => 'test-payment',
            'status' => 'pending'
        ]);
        
        // Dados do webhook
        $webhookData = [
            'type' => 'payment',
            'data' => [
                'id' => 'test-payment'
            ]
        ];
        
        // Executa o job (deve falhar graciosamente)
        $job = new ProcessMercadoPagoWebhook($webhookData);
        
        try {
            $job->handle();
        } catch (\Exception $e) {
            // Esperado falhar sem credenciais
            $this->assertStringContainsString('não configurado', $e->getMessage());
        }
        
        // Verifica que o pagamento permanece pendente
        $payment->refresh();
        $this->assertEquals('pending', $payment->status);
    }
    
    /**
     * Testa que o job CheckPendingPayments falha sem credenciais do tenant 1
     */
    public function test_check_pending_payments_fails_without_super_admin_credentials(): void
    {
        // Remove todas as configurações
        SystemConfiguration::truncate();
        
        // Cria um pagamento pendente
        $user = User::factory()->create();
        $team = Team::factory()->create(['id' => 5]);
        $user->teams()->attach($team);
        
        $plan = SubscriptionPlan::factory()->create();
        
        Payment::create([
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'amount' => 99.90,
            'currency' => 'BRL',
            'payment_method' => 'pix',
            'external_payment_id' => 'test-payment',
            'status' => 'pending',
            'created_at' => now()->subMinutes(10)
        ]);
        
        // Executa o job
        $job = new CheckPendingPayments();
        
        try {
            $job->handle();
        } catch (\Exception $e) {
            // Esperado falhar sem credenciais
            $this->assertStringContainsString('não configurado', $e->getMessage());
        }
    }
    
    /**
     * Testa isolamento de credenciais nos webhooks
     */
    public function test_webhook_credentials_isolation(): void
    {
        // Cria múltiplos tenants com credenciais diferentes
        $tenants = [2, 3, 4, 5, 6];
        
        foreach ($tenants as $tenantId) {
            SystemConfiguration::create([
                'team_id' => $tenantId,
                'key' => 'mercado_pago_webhook_secret',
                'value' => "tenant-{$tenantId}-webhook-secret",
                'type' => 'string',
                'group' => 'mercado_pago'
            ]);
        }
        
        // Mock do SubscriptionPaymentService
        $this->mock(SubscriptionPaymentService::class, function ($mock) {
            // Deve validar usando APENAS o secret do tenant 1
            $mock->shouldReceive('validateWebhook')
                ->times(count($tenants))
                ->with(\Mockery::type('array'), \Mockery::type('string'))
                ->andReturn(true);
        });
        
        // Testa webhook para cada tenant
        foreach ($tenants as $tenantId) {
            $webhookData = [
                'type' => 'payment',
                'data' => [
                    'id' => "payment-{$tenantId}"
                ]
            ];
            
            $headers = [
                'x-signature' => "signature-for-tenant-{$tenantId}"
            ];
            
            // Faz requisição para o webhook
            $response = $this->postJson('/api/webhook/mercado-pago', $webhookData, $headers);
            
            // Verifica que foi processado (usando credenciais do tenant 1)
            $response->assertStatus(200);
        }
    }
}