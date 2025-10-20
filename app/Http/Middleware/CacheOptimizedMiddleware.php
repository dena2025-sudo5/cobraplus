<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Models\SystemConfiguration;

/**
 * Middleware para Cache de Configurações
 * 
 * Cache configurações do sistema para evitar consultas desnecessárias
 */
class CacheOptimizedMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Cache configurações globais por 1 hora
        $globalConfigs = Cache::remember('system_global_configs', 3600, function() {
            return SystemConfiguration::where('team_id', 1)
                ->pluck('config_value', 'config_key')
                ->toArray();
        });
        
        // Cache configurações do team atual por 30 minutos
        if (auth()->check() && auth()->user()->currentTeam) {
            $teamId = auth()->user()->currentTeam->id;
            
            $teamConfigs = Cache::remember("system_team_configs_{$teamId}", 1800, function() use ($teamId) {
                return SystemConfiguration::where('team_id', $teamId)
                    ->pluck('config_value', 'config_key')
                    ->toArray();
            });
            
            // Disponibiliza configurações para a aplicação
            config(['app.team_configs' => $teamConfigs]);
        }
        
        config(['app.global_configs' => $globalConfigs]);
        
        return $next($request);
    }
}