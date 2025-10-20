<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    /**
     * Recebe webhooks da Evolution API conforme especificação do guia
     * Eventos: CONNECTION_UPDATE, QR_CODE_UPDATE, MESSAGES_UPSERT, STATUS_INSTANCE
     */
    public function evolutionApi(Request $request, string $instance): \Illuminate\Http\JsonResponse
    {
        try {
            $event = $request->input('event');
            $data = $request->input('data');
            
            audit_log('Webhook Evolution API recebido', [
                'instance' => $instance,
                'event' => $event,
                'data_summary' => is_array($data) ? array_keys($data) : 'not_array',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);

            // Processa diferentes tipos de eventos conforme guia
            switch ($event) {
                case 'connection.update':
                case 'CONNECTION_UPDATE':
                    $this->handleConnectionUpdate($instance, $data);
                    break;
                    
                case 'qr.update':
                case 'QR_CODE_UPDATE':
                    $this->handleQrUpdate($instance, $data);
                    break;
                    
                case 'messages.upsert':
                case 'MESSAGES_UPSERT':
                    $this->handleMessageUpsert($instance, $data);
                    break;
                    
                case 'status.instance':
                case 'STATUS_INSTANCE':
                    $this->handleInstanceStatus($instance, $data);
                    break;
                    
                default:
                    Log::warning('Evento webhook desconhecido', [
                        'instance' => $instance,
                        'event' => $event
                    ]);
            }

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error('Erro ao processar webhook Evolution API', [
                'instance' => $instance,
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return response()->json(['error' => 'Internal error'], 500);
        }
    }

    /**
     * Processa mudanças de status de conexão
     */
    private function handleConnectionUpdate(string $instance, ?array $data): void
    {
        $state = $data['state'] ?? 'unknown';
        
        audit_log('Atualização de conexão', [
            'instance' => $instance,
            'state' => $state,
            'data' => $data
        ]);

        // Aqui pode implementar lógica para notificar usuários sobre mudanças de status
        // Exemplo: enviar notificação em tempo real via WebSocket ou salvar no banco
    }

    /**
     * Processa atualizações do QR Code
     */
    private function handleQrUpdate(string $instance, ?array $data): void
    {
        $qrCode = $data['qr'] ?? null;
        
        audit_log('Atualização de QR Code', [
            'instance' => $instance,
            'has_qr' => !empty($qrCode)
        ]);

        // Aqui pode implementar lógica para atualizar QR Code na interface
        // Exemplo: cache do QR Code, notificação para frontend via WebSocket
    }

    /**
     * Processa mensagens recebidas
     */
    private function handleMessageUpsert(string $instance, ?array $data): void
    {
        audit_log('Nova mensagem recebida', [
            'instance' => $instance,
            'message_count' => is_array($data) ? count($data) : 0
        ]);

        // Aqui pode implementar lógica para processar mensagens recebidas
        // Exemplo: salvar no banco, disparar automações, responder automaticamente
    }

    /**
     * Processa status geral da instância
     */
    private function handleInstanceStatus(string $instance, ?array $data): void
    {
        audit_log('Status da instância atualizado', [
            'instance' => $instance,
            'status_data' => $data
        ]);

        // Aqui pode implementar lógica para monitorar saúde das instâncias
        // Exemplo: alertas de desconexão, métricas de uptime
    }
}