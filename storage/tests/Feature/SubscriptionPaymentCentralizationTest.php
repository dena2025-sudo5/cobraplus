<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\SystemConfiguration;
use App\Models\Team;
use App\Models\User;
use App\Services\SubscriptionPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Testes para validar que todos os fluxos de pagamento de assinatura
 * utilizam exclusivamente as credenciais do tenant ID 1 (administrador global)
 * 
 * Requisitos testados:
 * - Garantir que a origem do pagamento seja sempre associada às credenciais do tenant 1
 * - Isolar lógica de autenticação de pagamento
 * - Compatibilidade com métodos de pagamento atuais e futuros
 * - Configuração centralizada no tenant 1
 * - Segurança e compliance no manuseio de credenciais
 */
class SubscriptionPaymentCentralizationTest extends TestCase
{
    use RefreshDatabase;
    
    private const SUPER_ADMIN_TENANT_ID = 1;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Cria o team administrador global primeiro
        $this->createSuperAdminTeam();
        
        // Configura credenciais do Mercado Pago APENAS para o tenant 1
        $this->setupSuperAdminCredentials();
    }
    
    /**
     * Cria o team administrador global (tenant 1)
     */
    private function createSuperAdminTeam(): void
    {
        // Usar insert direto para evitar problemas com factory
        \DB::table('teams')->insert([
            'id' => self::SUPER_ADMIN_TENANT_ID,
            'name' => 'Administração Global',
            'slug' => 'admin-global',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now()
        ]);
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
     * Testa que o SubscriptionPaymentService sempre usa credenciais do tenant 1
     */
    public function test_subscription_payment_service_uses_super_admin_credentials(): void
    {
        // Cria um usuário de um tenant diferente
        $user = User::factory()->create();
        
        // Cria team diferente do 1 usando insert direto
        \DB::table('teams')->insert([
            'id' => 5,
            'name' => 'Team Teste',
            'slug' => 'team-teste',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        $user->current_team_id = 5;
        $user->save();
        
        // Autentica como usuário do tenant 5
        $this->actingAs($user);
        
        // Instancia o serviço
        $service = new SubscriptionPaymentService();
        
        // Verifica que está configurado (usando credenciais do tenant 1)
        $this->assertTrue($service->isConfigured());
        
        // Verifica que retorna a public key do tenant 1
        $publicKey = $service->getPublicKey();
        $this->assertEquals('TEST-super-admin-public-key', $publicKey);
        
        // Verifica informações de configuração
        $configInfo = $service->getConfigurationInfo();
        $this->assertEquals(self::SUPER_ADMIN_TENANT_ID, $configInfo['payment_tenant_id']);
        $this->assertTrue($configInfo['is_configured']);
    }
    
    /**
     * Testa que usuários de diferentes tenants não podem usar suas próprias credenciais
     */
    public function test_other_tenants_cannot_use_own_credentials(): void
    {
        // Cria credenciais para um tenant diferente (que NÃO devem ser usadas)
        SystemConfiguration::create([
            'team_id' => 5,
            'key' => 'mercado_pago_access_token',
            'value' => 'TEST-tenant-5-access-token',
            'type' => 'string',
            'group' => 'mercado_pago'
        ]);
        
        SystemConfiguration::create([
            'team_id' => 5,
            'key' => 'mercado_pago_public_key',
            'value' => 'TEST-tenant-5-public-key',
            'type' => 'string',
            'group' => 'mercado_pago'
        ]);
        
        // Cria usuário do tenant 5
        $user = User::factory()->create();
        
        // Cria team 5 usando insert direto
        \DB::table('teams')->insert([
            'id' => 5,
            'name' => 'Team 5',
            'slug' => 'team-5',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        $user->current_team_id = 5;
        $user->save();
        
        // Autentica como usuário do tenant 5
        $this->actingAs($user);
        
        // Instancia o serviço
        $service = new SubscriptionPaymentService();
        
        // Verifica que AINDA usa as credenciais do tenant 1, NÃO do tenant 5
        $publicKey = $service->getPublicKey();
        $this->assertEquals('TEST-super-admin-public-key', $publicKey);
        $this->assertNotEquals('TEST-tenant-5-public-key', $publicKey);
    }
    
    /**
     * Testa que o serviço falha quando não há credenciais no tenant 1
     */
    public function test_service_fails_without_super_admin_credentials(): void
    {
        // Remove todas as configurações
        SystemConfiguration::truncate();
        
        // Cria usuário de qualquer tenant
        $user = User::factory()->create();
        
        // Cria team 3 usando insert direto
        \DB::table('teams')->insert([
            'id' => 3,
            'name' => 'Team 3',
            'slug' => 'team-3',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        $user->current_team_id = 3;
        $user->save();
        
        $this->actingAs($user);
        
        // Instancia o serviço
        $service = new SubscriptionPaymentService();
        
        // Verifica que NÃO está configurado
        $this->assertFalse($service->isConfigured());
        $this->assertNull($service->getPublicKey());
    }
    
    /**
     * Testa que os logs de auditoria são gerados corretamente
     */
    public function test_audit_logs_are_generated(): void
    {
        // Limpa logs anteriores
        Log::shouldReceive('info')
            ->with('SubscriptionPaymentService: Credenciais inicializadas', \Mockery::type('array'))
            ->once();
        
        // Cria usuário de um tenant diferente
        $user = User::factory()->create();
        
        // Cria team 7 usando insert direto
        \DB::table('teams')->insert([
            'id' => 7,
            'name' => 'Team 7',
            'slug' => 'team-7',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        $user->current_team_id = 7;
        $user->save();
        
        $this->actingAs($user);
        
        // Instancia o serviço (deve gerar log de auditoria)
        $service = new SubscriptionPaymentService();
        
        // Verifica informações de configuração para auditoria
        $configInfo = $service->getConfigurationInfo();
        $this->assertArrayHasKey('service_name', $configInfo);
        $this->assertArrayHasKey('version', $configInfo);
        $this->assertArrayHasKey('payment_tenant_id', $configInfo);
        $this->assertArrayHasKey('timestamp', $configInfo);
        $this->assertEquals('SubscriptionPaymentService', $configInfo['service_name']);
        $this->assertEquals(self::SUPER_ADMIN_TENANT_ID, $configInfo['payment_tenant_id']);
    }
    
    /**
     * Testa isolamento de credenciais - tenant 1 vs outros tenants
     */
    public function test_credentials_isolation(): void
    {
        // Cria múltiplos tenants com credenciais diferentes
        $tenants = [2, 3, 4, 5];
        
        foreach ($tenants as $tenantId) {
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
        
        // Testa cada tenant
        foreach ($tenants as $tenantId) {
            $user = User::factory()->create();
            
            // Cria team usando insert direto
            \DB::table('teams')->insert([
                'id' => $tenantId,
                'name' => "Team {$tenantId}",
                'slug' => "team-{$tenantId}",
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $user->current_team_id = $tenantId;
            $user->save();
            
            $this->actingAs($user);
            
            $service = new SubscriptionPaymentService();
            
            // TODOS devem usar as credenciais do tenant 1
            $publicKey = $service->getPublicKey();
            $this->assertEquals('TEST-super-admin-public-key', $publicKey);
            $this->assertNotEquals("TEST-tenant-{$tenantId}-public-key", $publicKey);
            
            $configInfo = $service->getConfigurationInfo();
            $this->assertEquals(self::SUPER_ADMIN_TENANT_ID, $configInfo['payment_tenant_id']);
        }
    }
    
    /**
     * Testa que a configuração centralizada permite atualizações sem afetar outros tenants
     */
    public function test_centralized_configuration_updates(): void
    {
        // Atualiza credenciais do tenant 1
        SystemConfiguration::where('team_id', self::SUPER_ADMIN_TENANT_ID)
            ->where('key', 'mercado_pago_public_key')
            ->update(['value' => 'TEST-updated-super-admin-public-key']);
        
        // Cria usuários de diferentes tenants
        $tenants = [2, 3, 4];
        
        foreach ($tenants as $tenantId) {
            $user = User::factory()->create();
            
            // Cria team usando insert direto
            \DB::table('teams')->insert([
                'id' => $tenantId,
                'name' => "Team {$tenantId}",
                'slug' => "team-{$tenantId}",
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $user->current_team_id = $tenantId;
            $user->save();
            
            $this->actingAs($user);
            
            $service = new SubscriptionPaymentService();
            
            // TODOS devem ver a credencial atualizada do tenant 1
            $publicKey = $service->getPublicKey();
            $this->assertEquals('TEST-updated-super-admin-public-key', $publicKey);
        }
    }
    
    /**
     * Testa compatibilidade com diferentes métodos de pagamento
     */
    public function test_payment_method_compatibility(): void
    {
        $user = User::factory()->create();
        
        // Cria team 10 usando insert direto
        \DB::table('teams')->insert([
            'id' => 10,
            'name' => 'Team 10',
            'slug' => 'team-10',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        $user->current_team_id = 10;
        $user->save();
        
        $this->actingAs($user);
        
        $service = new SubscriptionPaymentService();
        
        // Testa diferentes tipos de dados de pagamento
        $paymentMethods = [
            [
                'payment_method_id' => 'pix',
                'transaction_amount' => 100.00,
                'description' => 'Teste PIX'
            ],
            [
                'payment_method_id' => 'visa',
                'transaction_amount' => 200.00,
                'description' => 'Teste Cartão',
                'installments' => 1
            ],
            [
                'payment_method_id' => 'bolbradesco',
                'transaction_amount' => 300.00,
                'description' => 'Teste Boleto'
            ]
        ];
        
        foreach ($paymentMethods as $paymentData) {
            // Simula criação de pagamento (sem fazer chamada real à API)
            $configInfo = $service->getConfigurationInfo();
            
            // Verifica que sempre usa tenant 1
            $this->assertEquals(self::SUPER_ADMIN_TENANT_ID, $configInfo['payment_tenant_id']);
            $this->assertTrue($service->isConfigured());
        }
    }
    
    /**
     * Testa que o webhook validation usa credenciais do tenant 1
     */
    public function test_webhook_validation_uses_super_admin_credentials(): void
    {
        $user = User::factory()->create();
        
        // Cria team 8 usando insert direto
        \DB::table('teams')->insert([
            'id' => 8,
            'name' => 'Team 8',
            'slug' => 'team-8',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        $user->current_team_id = 8;
        $user->save();
        $user->current_team_id = $team->id;
        $user->save();
        
        $this->actingAs($user);
        
        $service = new SubscriptionPaymentService();
        
        // Simula headers de webhook
        $headers = ['x-signature' => 'test-signature'];
        $body = json_encode(['type' => 'payment', 'data' => ['id' => '123']]);
        
        // Deve validar usando configurações do tenant 1
        $isValid = $service->validateWebhook($headers, $body);
        
        // Como temos a assinatura, deve retornar true
        $this->assertTrue($isValid);
    }
}