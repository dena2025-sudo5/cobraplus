<?php

namespace App\Http\Controllers\Refactored;

use App\Http\Controllers\Controller;
use App\Services\Refactored\ConfigurationManager;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Webhook controller seguro
 * 
 * RESOLVE:
 * ✅ Aceita qualquer requisição sem validação
 * ✅ Logs inseguros com dados sensíveis
 * ✅ Sem verificação de origem
 * ✅ Eventos não validados
 */
class SecureWebhookController extends Controller
{
    private ConfigurationManager $configManager;
    private array $allowedEvents;
    private array $trustedIps;
    
    public function __construct(ConfigurationManager $configManager)
    {
        $this->configManager = $configManager;
        
        // Eventos permitidos conforme guia Evolution API
        $this->allowedEvents = [
            'connection.update',
            'qr.update', 
            'messages.upsert',
            'status.instance',
            'CONNECTION_UPDATE',
            'QR_CODE_UPDATED',
            'MESSAGES_UPSERT', 
            'INSTANCE_STATUS'
        ];
        
        // IPs confiáveis (configurável via env)
        $this->trustedIps = array_filter(explode(',', env('EVOLUTION_API_TRUSTED_IPS', '')));
    }
    
    /**
     * Processa webhook da Evolution API com validação rigorosa
     */
    public function evolutionApi(Request $request, string $instance): Response
    {
        try {
            // Rate limiting por IP
            $key = 'webhook:' . $request->ip();
            if (RateLimiter::tooManyAttempts($key, 100)) {
                Log::warning('SecureWebhookController: Rate limit excedido', [
                    'ip' => $request->ip(),
                    'instance' => $instance
                ]);
                
                return response('Rate limit exceeded', 429);
            }
            
            RateLimiter::hit($key, 60); // 100 requests por minuto
            
            // Validação de origem
            if (!$this->validateOrigin($request)) {
                return response('Forbidden', 403);
            }
            
            // Validação do formato da instância
            if (!$this->validateInstanceFormat($instance)) {
                Log::warning('SecureWebhookController: Formato de instância inválido', [
                    'instance' => $instance,
                    'ip' => $request->ip()
                ]);
                
                return response('Invalid instance format', 400);
            }
            
            // Validação do payload
            $payload = $request->all();
            if (!$this->validatePayload($payload)) {
                return response('Invalid payload', 400);
            }
            
            // Processa evento
            $this->processWebhookEvent($instance, $payload);
            
            return response('OK', 200);
            
        } catch (\Exception $e) {
            Log::error('SecureWebhookController: Erro no processamento', [
                'instance' => $instance,
                'error' => $e->getMessage(),
                'ip' => $request->ip()
            ]);
            
            return response('Internal Server Error', 500);
        }
    }
    
    /**
     * Valida origem da requisição
     */
    private function validateOrigin(Request $request): bool
    {
        $clientIp = $request->ip();
        
        // Se não há IPs confiáveis configurados, aceita qualquer origem (desenvolvimento)
        if (empty($this->trustedIps)) {
            if (app()->environment('production')) {
                Log::warning('SecureWebhookController: IPs confiáveis não configurados em produção');
                return false;
            }
            return true;
        }
        
        // Verifica se IP está na lista de confiáveis
        $isAllowed = in_array($clientIp, $this->trustedIps);
        
        if (!$isAllowed) {
            Log::warning('SecureWebhookController: IP não autorizado', [
                'ip' => $clientIp,
                'trusted_ips' => $this->trustedIps
            ]);
        }
        
        return $isAllowed;
    }
    
    /**
     * Valida formato da instância (tenant-{id}-{slug})
     */
    private function validateInstanceFormat(string $instance): bool
    {
        // Padrão: tenant-{id}-{slug}
        $pattern = '/^tenant-\d+-[a-zA-Z0-9\-_]+$/';
        
        return preg_match($pattern, $instance) === 1;
    }
    
    /**
     * Valida payload do webhook
     */
    private function validatePayload(array $payload): bool
    {
        // Deve ter pelo menos um evento
        if (empty($payload)) {
            return false;
        }
        
        // Se tem evento, deve ser um evento permitido
        if (isset($payload['event'])) {
            return in_array($payload['event'], $this->allowedEvents);
        }
        
        // Se tem data com event, valida também
        if (isset($payload['data']['event'])) {
            return in_array($payload['data']['event'], $this->allowedEvents);
        }
        
        // Aceita payloads sem evento específico (podem ser status updates)
        return true;
    }
    
    /**
     * Processa evento do webhook
     */
    private function processWebhookEvent(string $instance, array $payload): void
    {
        $event = $payload['event'] ?? $payload['data']['event'] ?? 'unknown';
        
        // Log seguro (sem dados sensíveis)
        audit_log('SecureWebhookController: Evento recebido', [
            'instance' => $instance,
            'event' => $event,
            'timestamp' => now()->toISOString(),
            'has_data' => !empty($payload['data'])
        ]);
        
        // Processa baseado no tipo de evento
        match ($event) {
            'connection.update', 'CONNECTION_UPDATE' => $this->handleConnectionUpdate($instance, $payload),
            'qr.update', 'QR_CODE_UPDATED' => $this->handleQrUpdate($instance, $payload),
            'messages.upsert', 'MESSAGES_UPSERT' => $this->handleMessageUpdate($instance, $payload),
            'status.instance', 'INSTANCE_STATUS' => $this->handleStatusUpdate($instance, $payload),
            default => $this->handleUnknownEvent($instance, $event, $payload)
        };
    }
    
    /**
     * Trata atualização de conexão
     */
    private function handleConnectionUpdate(string $instance, array $payload): void
    {
        $state = $payload['data']['state'] ?? 'unknown';
        
        audit_log('SecureWebhookController: Atualização de conexão', [
            'instance' => $instance,
            'state' => $state,
            'event' => 'connection_update'
        ]);
        
        // Aqui você pode adicionar lógica específica:
        // - Notificar usuário sobre mudança de status
        // - Atualizar cache de status
        // - Disparar eventos internos
        
        // Exemplo: limpar cache de status
        cache()->forget("instance_status:{$instance}");
    }
    
    /**
     * Trata atualização de QR Code
     */
    private function handleQrUpdate(string $instance, array $payload): void
    {
        audit_log('SecureWebhookController: QR Code atualizado', [
            'instance' => $instance,
            'event' => 'qr_update'
        ]);
        
        // Limpa cache de QR Code para forçar nova busca
        cache()->forget("qr_code:{$instance}");
    }
    
    /**
     * Trata mensagens recebidas
     */
    private function handleMessageUpdate(string $instance, array $payload): void
    {
        // Extrai informações básicas sem expor dados sensíveis
        $messageCount = count($payload['data']['messages'] ?? []);
        
        audit_log('SecureWebhookController: Mensagens recebidas', [
            'instance' => $instance,
            'message_count' => $messageCount,
            'event' => 'messages_received'
        ]);
        
        // Aqui você pode:
        // - Processar mensagens recebidas
        // - Implementar auto-resposta
        // - Salvar histórico de conversas
        // - Disparar notificações
    }
    
    /**
     * Trata atualização de status da instância
     */
    private function handleStatusUpdate(string $instance, array $payload): void
    {
        audit_log('SecureWebhookController: Status da instância atualizado', [
            'instance' => $instance,
            'event' => 'status_update'
        ]);
        
        // Limpa cache relacionado ao status
        cache()->forget("instance_status:{$instance}");
    }
    
    /**
     * Trata eventos desconhecidos
     */
    private function handleUnknownEvent(string $instance, string $event, array $payload): void
    {
        Log::warning('SecureWebhookController: Evento desconhecido recebido', [
            'instance' => $instance,
            'event' => $event,
            'payload_keys' => array_keys($payload)
        ]);
    }
    
    /**
     * Endpoint para teste de conectividade
     */
    public function healthCheck(): Response
    {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toISOString(),
            'service' => 'SecureWebhookController'
        ]);
    }
}