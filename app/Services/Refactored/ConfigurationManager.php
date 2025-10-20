<?php

namespace App\Services\Refactored;

use App\Models\Team;
use App\Models\SystemConfiguration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Gerenciador centralizado de configurações
 * 
 * RESOLVE:
 * ✅ Múltiplas consultas ao banco
 * ✅ Acoplamento com SystemConfiguration
 * ✅ Validação de nomenclatura inconsistente
 * ✅ Sem cache de configurações
 */
class ConfigurationManager
{
    private const CACHE_TTL = 300; // 5 minutos
    private const CACHE_PREFIX = 'config_manager';
    
    /**
     * Obtém nome da instância conforme guia Evolution API
     * Formato: tenant-{id}-{slug}
     * NÃO persiste no banco (conforme especificação)
     */
    public function getInstanceName(Team $team): string
    {
        // Gera nome dinâmico conforme guia (SEM persistir)
        $slug = Str::slug($team->slug ?? $team->name ?? "team{$team->id}");
        $instanceName = "tenant-{$team->id}-{$slug}";
        
        // Limita a 50 caracteres para compatibilidade
        if (strlen($instanceName) > 50) {
            $instanceName = "tenant-{$team->id}-" . substr($slug, 0, 50 - strlen("tenant-{$team->id}-"));
        }
        
        Log::debug('ConfigurationManager: Nome de instância gerado', [
            'team_id' => $team->id,
            'team_name' => $team->name,
            'instance_name' => $instanceName,
            'method' => 'dynamic_generation'
        ]);
        
        return $instanceName;
    }
    
    /**
     * Valida se tenant pode acessar instância específica
     */
    public function validateTenantAccess(Team $team, string $instanceName): bool
    {
        $expectedName = $this->getInstanceName($team);
        $hasAccess = $instanceName === $expectedName;
        
        if (!$hasAccess) {
            Log::warning('ConfigurationManager: Acesso negado à instância', [
                'team_id' => $team->id,
                'requested_instance' => $instanceName,
                'expected_instance' => $expectedName,
                'ip_address' => request()->ip(),
                'user_id' => auth()->id()
            ]);
        }
        
        return $hasAccess;
    }
    
    /**
     * Obtém configurações da Evolution API com cache
     */
    public function getEvolutionApiConfig(?int $teamId = null): array
    {
        $cacheKey = self::CACHE_PREFIX . ':evolution_api:' . ($teamId ?? 'global');
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($teamId) {
            // Busca configurações no grupo 'whatsapp' (onde são realmente salvas)
            $config = [
                'base_url' => $this->getConfigValue('whatsapp', 'whatsapp_api_url', $teamId),
                'api_key' => $this->getConfigValue('whatsapp', 'whatsapp_api_key', $teamId),
                'webhook_url' => $this->getConfigValue('whatsapp', 'whatsapp_webhook_url', $teamId),
                'timeout' => (int) $this->getConfigValue('whatsapp', 'whatsapp_timeout', $teamId, 30),
                'retry_attempts' => (int) $this->getConfigValue('whatsapp', 'whatsapp_retry_attempts', $teamId, 3),
                'enabled' => (bool) $this->getConfigValue('whatsapp', 'whatsapp_enabled', $teamId, false),
            ];
            
            // Fallback para variáveis de ambiente se não configurado
            $config['base_url'] = $config['base_url'] ?: env('EVOLUTION_API_BASE_URL');
            $config['api_key'] = $config['api_key'] ?: env('EVOLUTION_API_KEY');
            
            Log::debug('ConfigurationManager: Configuração Evolution API carregada', [
                'team_id' => $teamId,
                'has_base_url' => !empty($config['base_url']),
                'has_api_key' => !empty($config['api_key']),
                'enabled' => $config['enabled']
            ]);
            
            return $config;
        });
    }
    
    /**
     * Obtém configurações de WhatsApp com cache
     */
    public function getWhatsAppConfig(int $teamId): array
    {
        $cacheKey = self::CACHE_PREFIX . ':whatsapp:' . $teamId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($teamId) {
            return [
                'auto_reply_enabled' => $this->getConfigValue('whatsapp', 'auto_reply_enabled', $teamId, false),
                'auto_reply_message' => $this->getConfigValue('whatsapp', 'auto_reply_message', $teamId),
                'business_hours_enabled' => $this->getConfigValue('whatsapp', 'business_hours_enabled', $teamId, false),
                'business_hours_start' => $this->getConfigValue('whatsapp', 'business_hours_start', $teamId, '09:00'),
                'business_hours_end' => $this->getConfigValue('whatsapp', 'business_hours_end', $teamId, '18:00'),
                'webhook_events' => $this->getConfigValue('whatsapp', 'webhook_events', $teamId, [
                    'connection.update',
                    'qr.update',
                    'messages.upsert',
                    'status.instance'
                ]),
            ];
        });
    }
    
    /**
     * Define configuração com invalidação de cache
     */
    public function setConfig(string $group, string $key, $value, ?int $teamId = null): void
    {
        SystemConfiguration::updateOrCreate(
            [
                'team_id' => $teamId,
                'group' => $group,
                'key' => $key
            ],
            [
                'value' => is_array($value) ? json_encode($value) : $value,
                'description' => "Configuração {$group}.{$key}"
            ]
        );
        
        // Invalida cache relacionado
        $this->invalidateCache($group, $teamId);
        
        Log::info('ConfigurationManager: Configuração atualizada', [
            'group' => $group,
            'key' => $key,
            'team_id' => $teamId
        ]);
    }
    
    /**
     * Obtém valor de configuração com fallback
     */
    private function getConfigValue(string $group, string $key, ?int $teamId = null, $default = null)
    {
        $config = SystemConfiguration::where('group', $group)
            ->where('key', $key)
            ->where('team_id', $teamId)
            ->first();
            
        if (!$config) {
            return $default;
        }
        
        // Tenta decodificar JSON, senão retorna valor bruto
        $value = $config->value;
        $decoded = json_decode($value, true);
        
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }
    
    /**
     * Invalida cache de configurações
     */
    public function invalidateCache(string $group, ?int $teamId = null): void
    {
        $patterns = [
            self::CACHE_PREFIX . ':' . $group . ':' . ($teamId ?? 'global'),
            self::CACHE_PREFIX . ':' . $group . ':*'
        ];
        
        foreach ($patterns as $pattern) {
            if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
                $keys = Cache::getRedis()->keys($pattern);
                if (!empty($keys)) {
                    Cache::getRedis()->del($keys);
                }
            } else {
                // Para outros drivers, limpa chaves específicas
                Cache::forget($pattern);
            }
        }
        
        Log::debug('ConfigurationManager: Cache invalidado', [
            'group' => $group,
            'team_id' => $teamId
        ]);
    }
    
    /**
     * Verifica se Evolution API está configurada
     */
    public function isEvolutionApiConfigured(?int $teamId = null): bool
    {
        $config = $this->getEvolutionApiConfig($teamId);
        
        return !empty($config['base_url']) && !empty($config['api_key']);
    }
    
    /**
     * Obtém URL do webhook para instância
     */
    public function getWebhookUrl(string $instanceName): string
    {
        $baseUrl = config('app.url');
        return "{$baseUrl}/webhooks/evolution-api/{$instanceName}";
    }
    
    /**
     * Limpa todo o cache de configurações
     */
    public function clearAllCache(): void
    {
        if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
            $keys = Cache::getRedis()->keys(self::CACHE_PREFIX . ':*');
            if (!empty($keys)) {
                Cache::getRedis()->del($keys);
                Log::info('ConfigurationManager: Todo cache limpo', [
                    'keys_removed' => count($keys)
                ]);
            }
        }
    }
}