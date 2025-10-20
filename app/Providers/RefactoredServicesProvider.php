<?php

namespace App\Providers;

use App\Services\Refactored\Contracts\ApiClientInterface;
use App\Services\Refactored\EvolutionApiClient;
use App\Services\Refactored\ConfigurationManager;
use App\Services\Refactored\EvolutionApiService;
use App\Services\Refactored\WhatsAppManager;
use Illuminate\Support\ServiceProvider;

/**
 * Service Provider para arquitetura refatorada
 * Configura injeção de dependência para classes refatoradas
 */
class RefactoredServicesProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind da interface para implementação concreta
        $this->app->bind(ApiClientInterface::class, EvolutionApiClient::class);
        
        // ConfigurationManager como singleton (cache compartilhado)
        $this->app->singleton(ConfigurationManager::class, function ($app) {
            return new ConfigurationManager();
        });
        
        // EvolutionApiClient como singleton (cache HTTP compartilhado)
        $this->app->singleton(EvolutionApiClient::class, function ($app) {
            $configManager = $app->make(ConfigurationManager::class);
            return new EvolutionApiClient($configManager);
        });
        
        // EvolutionApiService - permite injeção manual de team_id
        $this->app->bind(EvolutionApiService::class, function ($app, $parameters = []) {
            $teamId = $parameters['team_id'] ?? $this->getCurrentTeamId();
            
            $apiClient = $app->make(ApiClientInterface::class);
            
            // Configura o client para configurações globais do WhatsApp
            if (method_exists($apiClient, 'configureForTeam')) {
                $apiClient->configureForTeam(1);
            }
            
            return new EvolutionApiService(
                $apiClient,
                $app->make(ConfigurationManager::class),
                $teamId
            );
        });
        
        // WhatsAppManager - permite injeção manual de team
        $this->app->bind(WhatsAppManager::class, function ($app, $parameters = []) {
            $team = $parameters['team'] ?? $this->getCurrentTeam();
            
            if (!$team) {
                throw new \Exception('Team não encontrado para WhatsAppManager. Use app()->makeWith(WhatsAppManager::class, [\'team\' => $team])');
            }
            
            return new WhatsAppManager(
                $team,
                $app->makeWith(EvolutionApiService::class, ['team_id' => $team->id]),
                $app->make(ConfigurationManager::class)
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Registra comandos artisan se necessário
        if ($this->app->runningInConsole()) {
            // Aqui você pode registrar comandos específicos da arquitetura refatorada
        }
    }
    
    /**
     * Obtém team atual do usuário autenticado
     */
    private function getCurrentTeam(): ?\App\Models\Team
    {
        if (!auth()->check()) {
            return null;
        }
        
        return auth()->user()->currentTeam;
    }
    
    /**
     * Obtém ID do team atual
     */
    private function getCurrentTeamId(): ?int
    {
        $team = $this->getCurrentTeam();
        return $team?->id;
    }
}