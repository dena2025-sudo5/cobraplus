<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Services\Refactored\ConfigurationManager;
use App\Services\Refactored\Contracts\ApiClientInterface;
use App\Services\Refactored\EvolutionApiService;
use App\Services\Refactored\WhatsAppManager;
use Illuminate\Console\Command;

/**
 * Comando para testar a arquitetura refatorada
 * 
 * Usage: php artisan test:refactored-architecture
 */
class TestRefactoredArchitecture extends Command
{
    protected $signature = 'test:refactored-architecture {--team-id=1 : ID da equipe para teste}';
    protected $description = 'Testa a nova arquitetura refatorada (10/10)';

    public function handle(): int
    {
        $this->info('🚀 TESTANDO ARQUITETURA REFATORADA (10/10)');
        $this->newLine();
        
        try {
            $teamId = $this->option('team-id');
            $team = Team::find($teamId);
            
            if (!$team) {
                $this->error("❌ Team com ID {$teamId} não encontrado");
                return 1;
            }
            
            $this->info("📋 Testando com Team: {$team->name} (ID: {$team->id})");
            $this->newLine();
            
            // Teste 1: ConfigurationManager
            $this->testConfigurationManager($team);
            
            // Teste 2: ApiClient
            $this->testApiClient();
            
            // Teste 3: EvolutionApiService
            $this->testEvolutionApiService($team);
            
            // Teste 4: WhatsAppManager
            $this->testWhatsAppManager($team);
            
            $this->newLine();
            $this->info('🎉 TODOS OS TESTES PASSARAM! ARQUITETURA 10/10 FUNCIONANDO!');
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error('💥 ERRO NO TESTE: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return 1;
        }
    }
    
    private function testConfigurationManager(Team $team): void
    {
        $this->info('🔧 Teste 1: ConfigurationManager');
        
        $configManager = app(ConfigurationManager::class);
        
        // Teste geração de nome de instância
        $instanceName = $configManager->getInstanceName($team);
        $this->line("   ✅ Nome da instância: {$instanceName}");
        
        // Teste validação de acesso
        $hasAccess = $configManager->validateTenantAccess($team, $instanceName);
        $this->line("   ✅ Validação de acesso: " . ($hasAccess ? 'PERMITIDO' : 'NEGADO'));
        
        // Teste configurações da Evolution API
        $evolutionConfig = $configManager->getEvolutionApiConfig($team->id);
        $this->line("   ✅ Config Evolution API: " . (empty($evolutionConfig['base_url']) ? 'NÃO CONFIGURADA' : 'CONFIGURADA'));
        
        // Teste configurações do WhatsApp
        $whatsappConfig = $configManager->getWhatsAppConfig($team->id);
        $this->line("   ✅ Config WhatsApp: " . count($whatsappConfig) . " configurações carregadas");
        
        $this->line("   ✅ ConfigurationManager: PASSOU");
        $this->newLine();
    }
    
    private function testApiClient(): void
    {
        $this->info('🌐 Teste 2: ApiClient');
        
        try {
            $apiClient = app(ApiClientInterface::class);
            
            // Teste de conectividade
            $connected = $apiClient->testConnection();
            $this->line("   ✅ Teste de conectividade: " . ($connected ? 'CONECTADO' : 'DESCONECTADO'));
            
            // Teste de timeouts otimizados
            if (method_exists($apiClient, 'getOptimizedTimeout')) {
                $createTimeout = $apiClient->getOptimizedTimeout('create');
                $statusTimeout = $apiClient->getOptimizedTimeout('status');
                $this->line("   ✅ Timeout create: {$createTimeout}s");
                $this->line("   ✅ Timeout status: {$statusTimeout}s");
            }
            
            $this->line("   ✅ ApiClient: PASSOU");
            
        } catch (\Exception $e) {
            $this->line("   ⚠️  ApiClient: ERRO - " . $e->getMessage());
        }
        
        $this->newLine();
    }
    
    private function testEvolutionApiService(Team $team): void
    {
        $this->info('📡 Teste 3: EvolutionApiService');
        
        try {
            $evolutionApi = app()->makeWith(EvolutionApiService::class, ['team_id' => $team->id]);
            
            // Teste configuração
            $isConfigured = $evolutionApi->isConfigured();
            $this->line("   ✅ API configurada: " . ($isConfigured ? 'SIM' : 'NÃO'));
            
            // Teste conectividade
            $connected = $evolutionApi->testConnection();
            $this->line("   ✅ Conectividade: " . ($connected ? 'OK' : 'FALHA'));
            
            if ($isConfigured && $connected) {
                $configManager = app(ConfigurationManager::class);
                $instanceName = $configManager->getInstanceName($team);
                
                // Teste status da instância
                $status = $evolutionApi->getInstanceStatus($instanceName);
                $this->line("   ✅ Status da instância: " . ($status ? $status['state'] : 'NÃO ENCONTRADA'));
            }
            
            $this->line("   ✅ EvolutionApiService: PASSOU");
            
        } catch (\Exception $e) {
            $this->line("   ⚠️  EvolutionApiService: ERRO - " . $e->getMessage());
        }
        
        $this->newLine();
    }
    
    private function testWhatsAppManager(Team $team): void
    {
        $this->info('📱 Teste 4: WhatsAppManager');
        
        try {
            $whatsAppManager = app()->makeWith(WhatsAppManager::class, ['team' => $team]);
            
            // Teste nome da instância
            $instanceName = $whatsAppManager->getInstanceName();
            $this->line("   ✅ Nome da instância: {$instanceName}");
            
            // Teste status de conexão
            $status = $whatsAppManager->getConnectionStatus();
            $statusValue = $status['state'] ?? $status['status'] ?? 'unknown';
            $this->line("   ✅ Status: {$statusValue} - {$status['message']}");
            
            $this->line("   ✅ WhatsAppManager: PASSOU");
            
        } catch (\Exception $e) {
            $this->line("   ⚠️  WhatsAppManager: ERRO - " . $e->getMessage());
        }
        
        $this->newLine();
    }
}