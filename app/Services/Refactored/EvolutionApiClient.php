<?php

namespace App\Services\Refactored;

use App\Services\Refactored\Contracts\ApiClientInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Cliente HTTP otimizado para Evolution API
 * 
 * RESOLVE:
 * ✅ Duplicação de métodos HTTP
 * ✅ Timeouts fixos (agora otimizados por operação)
 * ✅ Sem cache (implementa cache inteligente)
 * ✅ Sem retry logic (implementa backoff exponencial)
 */
class EvolutionApiClient implements ApiClientInterface
{
    private string $baseUrl;
    private string $apiKey;
    private array $timeouts;
    private ConfigurationManager $configManager;
    
    public function __construct(ConfigurationManager $configManager)
    {
        $this->configManager = $configManager;
        
        // Inicializa com configurações padrão (serão atualizadas dinamicamente)
        $this->baseUrl = '';
        $this->apiKey = '';
        
        // Timeouts otimizados por operação
        $this->timeouts = [
            'create' => 45,    // Criação de instância (mais demorado)
            'delete' => 30,    // Exclusão de instância
            'status' => 10,    // Verificação de status (rápido)
            'qrcode' => 15,    // Geração de QR Code
            'message' => 20,   // Envio de mensagem
            'default' => 30    // Padrão para outras operações
        ];
    }
    
    /**
     * GET com cache automático (30 segundos)
     */
    public function get(string $endpoint, array $params = [], int $timeout = 10): array
    {
        $cacheKey = $this->getCacheKey('GET', $endpoint, $params);
        
        return Cache::remember($cacheKey, 30, function () use ($endpoint, $params, $timeout) {
            return $this->executeRequest('GET', $endpoint, $params, $timeout);
        });
    }
    
    /**
     * POST com retry automático (backoff exponencial)
     */
    public function post(string $endpoint, array $data = [], int $timeout = 30): array
    {
        return $this->executeWithRetry('POST', $endpoint, $data, $timeout);
    }
    
    /**
     * DELETE com timeout otimizado
     */
    public function delete(string $endpoint, int $timeout = 30): array
    {
        return $this->executeRequest('DELETE', $endpoint, [], $timeout);
    }
    
    /**
     * Configura credenciais dinamicamente baseado no team
     */
    public function configureForTeam(?int $teamId = null): void
    {
        $config = $this->configManager->getEvolutionApiConfig($teamId);
        
        $this->baseUrl = rtrim($config['base_url'] ?? '', '/');
        $this->apiKey = $config['api_key'] ?? '';
        
        operation_log('EvolutionApiClient: Configurado para team', [
            'team_id' => $teamId,
            'has_base_url' => !empty($this->baseUrl),
            'has_api_key' => !empty($this->apiKey)
        ]);
    }
    
    /**
     * Testa conectividade com timeout baixo
     */
    public function testConnection(): bool
    {
        try {
            $response = $this->executeRequest('GET', '/manager/fetchInstances', [], 5);
            
            operation_log('EvolutionApiClient: Resposta do teste de conectividade', [
                'response_keys' => array_keys($response),
                'has_success' => isset($response['success']),
                'has_data' => isset($response['data']),
                'response_sample' => array_slice($response, 0, 3, true) // Primeiras 3 chaves para debug
            ]);
            
            // Verifica múltiplos formatos de resposta da Evolution API
            // Um array vazio é uma resposta válida (significa que não há instâncias, mas a API está funcionando)
            $isValid = isset($response['success']) || 
                      isset($response['data']) || 
                      isset($response['status']) ||
                      is_array($response); // Array vazio também é válido!
            
            operation_log('EvolutionApiClient: Resultado do teste de conectividade', [
                'is_valid' => $isValid,
                'response_type' => gettype($response),
                'is_array' => is_array($response),
                'array_count' => is_array($response) ? count($response) : 'N/A'
            ]);
            
            return $isValid;
            
        } catch (Exception $e) {
            Log::warning('EvolutionApiClient: Teste de conectividade falhou', [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
    
    /**
     * Testa conectividade com credenciais específicas (para configurações)
     */
    public function testConnectionWithCredentials(string $baseUrl, string $apiKey): array
    {
        try {
            operation_log('EvolutionApiClient: Testando conexão com credenciais específicas', [
                'base_url' => $baseUrl,
                'has_api_key' => !empty($apiKey)
            ]);
            
            $baseUrl = rtrim($baseUrl, '/');
            
            $response = Http::timeout(10)
                ->withHeaders([
                    'apikey' => $apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ])
                ->get($baseUrl . '/manager/fetchInstances');
            
            if ($response->successful()) {
                $data = $response->json();
                
                operation_log('EvolutionApiClient: Teste de conexão bem-sucedido', [
                    'status_code' => $response->status(),
                    'has_data' => isset($data['data'])
                ]);
                
                return [
                    'success' => true,
                    'message' => 'Conexão estabelecida com sucesso! Evolution API está respondendo.',
                    'status_code' => $response->status(),
                    'instances_count' => is_array($data['data'] ?? null) ? count($data['data']) : 0
                ];
            } else {
                Log::warning('EvolutionApiClient: Teste de conexão falhou - resposta não bem-sucedida', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body()
                ]);
                
                return [
                    'success' => false,
                    'message' => 'Falha na conexão. Status: ' . $response->status() . '. Verifique a URL e chave da API.',
                    'status_code' => $response->status()
                ];
            }
            
        } catch (Exception $e) {
            Log::error('EvolutionApiClient: Erro no teste de conexão com credenciais', [
                'error' => $e->getMessage(),
                'base_url' => $baseUrl
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro de conexão: ' . $e->getMessage() . '. Verifique se a URL está correta e acessível.',
                'error_type' => get_class($e)
            ];
        }
    }
    
    /**
     * Limpa cache de requisições GET
     */
    public function clearCache(): void
    {
        $pattern = 'evolution_api_cache:*';
        $keys = Cache::getRedis()->keys($pattern);
        
        if (!empty($keys)) {
            Cache::getRedis()->del($keys);
            operation_log('EvolutionApiClient: Cache limpo', [
                'keys_removed' => count($keys)
            ]);
        }
    }
    
    /**
     * Executa requisição com retry e backoff exponencial
     */
    private function executeWithRetry(string $method, string $endpoint, array $data, int $timeout, int $maxRetries = 3): array
    {
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            try {
                return $this->executeRequest($method, $endpoint, $data, $timeout);
            } catch (Exception $e) {
                $attempt++;
                
                if ($attempt >= $maxRetries) {
                    throw $e;
                }
                
                // Backoff exponencial: 1s, 2s, 4s
                $delay = pow(2, $attempt - 1);
                sleep($delay);
                
                Log::warning('EvolutionApiClient: Retry tentativa', [
                    'attempt' => $attempt,
                    'max_retries' => $maxRetries,
                    'delay' => $delay,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        throw new Exception('Máximo de tentativas excedido');
    }
    
    /**
     * Executa requisição HTTP com tratamento de erros
     */
    private function executeRequest(string $method, string $endpoint, array $data, int $timeout): array
    {
        if (empty($this->baseUrl) || empty($this->apiKey)) {
            throw new Exception('Evolution API não configurada corretamente');
        }
        
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        
        $response = Http::withHeaders([
            'apikey' => $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json'
        ])
        ->timeout($timeout)
        ->connectTimeout(10);
        
        // Executa requisição baseada no método
        $httpResponse = match (strtoupper($method)) {
            'GET' => $response->get($url, $data),
            'POST' => $response->post($url, $data),
            'DELETE' => $response->delete($url),
            default => throw new Exception("Método HTTP não suportado: {$method}")
        };
        
        // Trata resposta
        if ($httpResponse->successful()) {
            $responseData = $httpResponse->json() ?? [];
            
            // Log apenas em caso de debug (evita spam)
            if (config('app.debug')) {
                operation_log('EvolutionApiClient: Requisição bem-sucedida', [
                    'method' => $method,
                    'endpoint' => $endpoint,
                    'status' => $httpResponse->status()
                ]);
            }
            
            return $responseData;
        }
        
        // Log de erro
        Log::error('EvolutionApiClient: Erro na requisição', [
            'method' => $method,
            'endpoint' => $endpoint,
            'status' => $httpResponse->status(),
            'response' => $httpResponse->body()
        ]);
        
        throw new Exception(
            "Erro na API: {$httpResponse->status()} - " . 
            ($httpResponse->json('message') ?? 'Erro desconhecido')
        );
    }
    
    /**
     * Gera chave de cache para requisições GET
     */
    private function getCacheKey(string $method, string $endpoint, array $params): string
    {
        $key = implode(':', [
            'evolution_api_cache',
            $method,
            str_replace('/', '_', $endpoint),
            md5(serialize($params))
        ]);
        
        return $key;
    }
    
    /**
     * Obtém timeout otimizado baseado na operação
     */
    public function getOptimizedTimeout(string $operation): int
    {
        return $this->timeouts[$operation] ?? $this->timeouts['default'];
    }
}