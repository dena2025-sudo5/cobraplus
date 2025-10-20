<?php

namespace Tests\Feature;

use App\Http\Controllers\SubscriptionPaymentController;
use App\Models\SubscriptionPlan;
use App\Models\SystemConfiguration;
use App\Models\Team;
use App\Models\User;
use App\Services\SubscriptionPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Testes de integração para o SubscriptionPaymentController
 * Valida que o controller utiliza exclusivamente as credenciais do tenant 1
 * para todos os pagamentos de assinatura
 */
class SubscriptionPaymentControllerTest extends TestCase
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
    }
    
    /**
     * Testa que o checkout funciona para usuários de diferentes tenants
     * mas sempre usa credenciais do tenant 1
     */
    public function test_checkout_uses_super_admin_credentials_for_all_tenants(): void
    {
        // Cria plano de assinatura
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Plano Premium',
            'price' => 99.90,
            'billing_cycle' => 'monthly'
        ]);
        
        // Testa com usuários de diferentes tenants
        $tenants = [2, 3, 4, 5];
        
        foreach ($tenants as $tenantId) {
            // Cria usuário do tenant
            $user = User::factory()->create();
            $team = Team::factory()->create(['id' => $tenantId]);
            $user->teams()->attach($team);
            $user->current_team_id = $team->id;
            $user->save();
            
            // Autentica usuário
            $this->actingAs($user);
            
            // Faz requisição para checkout
            $response = $this->postJson('/api/subscription/checkout', [
                'plan_id' => $plan->id,
                'payment_method' => 'pix'
            ]);
            
            // Verifica que a resposta é bem-sucedida
            $response->assertStatus(200);
            
            // Verifica que retorna a public key do tenant 1
            $response->assertJsonStructure([
                'public_key',
                'payment_data'
            ]);
            
            $responseData = $response->json();
            $this->assertEquals('TEST-super-admin-public-key', $responseData['public_key']);
        }
    }
    
    /**
     * Testa que o controller falha quando não há credenciais no tenant 1
     */
    public function test_checkout_fails_without_super_admin_credentials(): void
    {
        // Remove todas as configurações
        SystemConfiguration::truncate();
        
        // Cria plano de assinatura
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Plano Premium',
            'price' => 99.90,
            'billing_cycle' => 'monthly'
        ]);
        
        // Cria usuário de qualquer tenant
        $user = User::factory()->create();
        $team = Team::factory()->create(['id' => 5]);
        $user->teams()->attach($team);
        $user->current_team_id = $team->id;
        $user->save();
        
        $this->actingAs($user);
        
        // Faz requisição para checkout
        $response = $this->postJson('/api/subscription/checkout', [
            'plan_id' => $plan->id,
            'payment_method' => 'pix'
        ]);
        
        // Verifica que retorna erro
        $response->assertStatus(400);
        $response->assertJson([
            'error' => 'Sistema de pagamento não configurado'
        ]);
    }
    
    /**
     * Testa que usuários de outros tenants não podem usar suas próprias credenciais
     */
    public function test_other_tenants_credentials_are_ignored(): void
    {
        // Cria credenciais para outros tenants (que devem ser ignoradas)
        $otherTenants = [2, 3, 4];
        
        foreach ($otherTenants as $tenantId) {
            SystemConfiguration::create([
                'team_id' => $tenantId,
                'key' => 'mercado_pago_access_token',
                'value' => "TEST-tenant-{$tenantId}-access-token",
                'type' => 'string',
                'group' => 'mercado_pago'
            ]);
            
            SystemConfiguration::create([
                'team_id' => $tenantId,
                'key' => 'mercado_pago_public_key',
                'value' => "TEST-tenant-{$tenantId}-public-key",
                'type' => 'string',
                'group' => 'mercado_pago'
            ]);
        }
        
        // Cria plano de assinatura
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Plano Premium',
            'price' => 99.90,
            'billing_cycle' => 'monthly'
        ]);
        
        // Testa cada tenant
        foreach ($otherTenants as $tenantId) {
            $user = User::factory()->create();
            $team = Team::factory()->create(['id' => $tenantId]);
            $user->teams()->attach($team);
            $user->current_team_id = $team->id;
            $user->save();
            
            $this->actingAs($user);
            
            // Faz requisição para checkout
            $response = $this->postJson('/api/subscription/checkout', [
                'plan_id' => $plan->id,
                'payment_method' => 'credit_card',
                'card_token' => 'test-card-token'
            ]);
            
            $response->assertStatus(200);
            
            // Verifica que SEMPRE usa a public key do tenant 1
            $responseData = $response->json();
            $this->assertEquals('TEST-super-admin-public-key', $responseData['public_key']);
            $this->assertNotEquals("TEST-tenant-{$tenantId}-public-key", $responseData['public_key']);
        }
    }
    
    /**
     * Testa diferentes métodos de pagamento
     */
    public function test_different_payment_methods_use_super_admin_credentials(): void
    {
        // Cria plano de assinatura
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Plano Premium',
            'price' => 99.90,
            'billing_cycle' => 'monthly'
        ]);
        
        // Cria usuário de um tenant diferente
        $user = User::factory()->create();
        $team = Team::factory()->create(['id' => 7]);
        $user->teams()->attach($team);
        $user->current_team_id = $team->id;
        $user->save();
        
        $this->actingAs($user);
        
        // Testa PIX
        $response = $this->postJson('/api/subscription/checkout', [
            'plan_id' => $plan->id,
            'payment_method' => 'pix'
        ]);
        
        $response->assertStatus(200);
        $responseData = $response->json();
        $this->assertEquals('TEST-super-admin-public-key', $responseData['public_key']);
        
        // Testa Cartão de Crédito
        $response = $this->postJson('/api/subscription/checkout', [
            'plan_id' => $plan->id,
            'payment_method' => 'credit_card',
            'card_token' => 'test-card-token',
            'installments' => 1
        ]);
        
        $response->assertStatus(200);
        $responseData = $response->json();
        $this->assertEquals('TEST-super-admin-public-key', $responseData['public_key']);
    }
    
    /**
     * Testa que os metadados de auditoria são incluídos nos pagamentos
     */
    public function test_payment_includes_audit_metadata(): void
    {
        // Cria plano de assinatura
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Plano Premium',
            'price' => 99.90,
            'billing_cycle' => 'monthly'
        ]);
        
        // Cria usuário de um tenant diferente
        $user = User::factory()->create();
        $team = Team::factory()->create(['id' => 9]);
        $user->teams()->attach($team);
        $user->current_team_id = $team->id;
        $user->save();
        
        $this->actingAs($user);
        
        // Mock do SubscriptionPaymentService para verificar metadados
        $this->mock(SubscriptionPaymentService::class, function ($mock) use ($user, $team) {
            $mock->shouldReceive('isConfigured')->andReturn(true);
            $mock->shouldReceive('getPublicKey')->andReturn('TEST-super-admin-public-key');
            $mock->shouldReceive('createSubscriptionPayment')
                ->once()
                ->with(\Mockery::on(function ($paymentData) use ($user, $team) {
                    // Verifica que os metadados de auditoria estão presentes
                    $this->assertArrayHasKey('metadata', $paymentData);
                    $this->assertEquals($user->id, $paymentData['metadata']['original_user_id']);
                    $this->assertEquals($team->id, $paymentData['metadata']['original_tenant_id']);
                    $this->assertEquals(1, $paymentData['metadata']['payment_tenant_id']);
                    $this->assertEquals('SubscriptionPaymentService', $paymentData['metadata']['service_name']);
                    $this->assertArrayHasKey('timestamp', $paymentData['metadata']);
                    
                    return true;
                }))
                ->andReturn([
                    'id' => 'test-payment-id',
                    'status' => 'pending',
                    'point_of_interaction' => [
                        'transaction_data' => [
                            'qr_code' => 'test-qr-code'
                        ]
                    ]
                ]);
        });
        
        // Faz requisição para checkout
        $response = $this->postJson('/api/subscription/checkout', [
            'plan_id' => $plan->id,
            'payment_method' => 'pix'
        ]);
        
        $response->assertStatus(200);
    }
    
    /**
     * Testa que a configuração centralizada é respeitada
     */
    public function test_centralized_configuration_is_respected(): void
    {
        // Atualiza credenciais do tenant 1
        SystemConfiguration::where('team_id', self::SUPER_ADMIN_TENANT_ID)
            ->where('key', 'mercado_pago_public_key')
            ->update(['value' => 'TEST-updated-super-admin-public-key']);
        
        // Cria plano de assinatura
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Plano Premium',
            'price' => 99.90,
            'billing_cycle' => 'monthly'
        ]);
        
        // Testa com usuários de diferentes tenants
        $tenants = [2, 3, 4];
        
        foreach ($tenants as $tenantId) {
            $user = User::factory()->create();
            $team = Team::factory()->create(['id' => $tenantId]);
            $user->teams()->attach($team);
            $user->current_team_id = $team->id;
            $user->save();
            
            $this->actingAs($user);
            
            // Faz requisição para checkout
            $response = $this->postJson('/api/subscription/checkout', [
                'plan_id' => $plan->id,
                'payment_method' => 'pix'
            ]);
            
            $response->assertStatus(200);
            
            // Verifica que TODOS usam a credencial atualizada do tenant 1
            $responseData = $response->json();
            $this->assertEquals('TEST-updated-super-admin-public-key', $responseData['public_key']);
        }
    }
    
    /**
     * Testa validação de entrada do controller
     */
    public function test_controller_input_validation(): void
    {
        // Cria usuário
        $user = User::factory()->create();
        $team = Team::factory()->create(['id' => 5]);
        $user->teams()->attach($team);
        $user->current_team_id = $team->id;
        $user->save();
        
        $this->actingAs($user);
        
        // Testa sem plan_id
        $response = $this->postJson('/api/subscription/checkout', [
            'payment_method' => 'pix'
        ]);
        $response->assertStatus(422);
        
        // Testa sem payment_method
        $response = $this->postJson('/api/subscription/checkout', [
            'plan_id' => 999
        ]);
        $response->assertStatus(422);
        
        // Testa com plan_id inválido
        $response = $this->postJson('/api/subscription/checkout', [
            'plan_id' => 999999,
            'payment_method' => 'pix'
        ]);
        $response->assertStatus(404);
    }
}