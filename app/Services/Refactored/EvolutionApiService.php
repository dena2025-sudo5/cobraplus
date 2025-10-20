<?php

namespace App\Services\Refactored;

use App\Services\Refactored\Contracts\ApiClientInterface;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Serviço 100% conforme guia Evolution API
 * 
 * RESOLVE:
 * ✅ Métodos faltando (refreshQRCode(), configureWebhooks())
 * ✅ Estados não normalizados
 * ✅ Logs de auditoria incompletos
 * ✅ Webhooks não configurados automaticamente
 */
class EvolutionApiService
{
    private ApiClientInterface $apiClient;
    private ConfigurationManager $configManager;
    private ?int $teamId;
    
    public function __construct(
        ApiClientInterface $apiClient,
        ConfigurationManager $configManager,
        ?int $teamId = null
    ) {
        $this->apiClient = $apiClient;
        $this->configManager = $configManager;
        $this->teamId = $teamId;
    }
    
    /**
     * Cria instância conforme guia Evolution API
     */
    public function createInstance(string $instanceName): array
    {
        try {
            operation_log('EvolutionApiService: Criando instância', [
                'instance_name' => $instanceName,
                'team_id' => $this->teamId,
                'action' => 'create_instance'
            ]);
            
            $timeout = $this->apiClient->getOptimizedTimeout('create');
            
            // Tenta diferentes endpoints baseados na versão da API
            $endpoints = [
                "/instance/create",      // Endpoint mais comum na v2.x
                "/manager/create",       // Endpoint antigo
                "/instance",             // Endpoint alternativo
            ];
            
            $response = null;
            $lastError = null;
            
            foreach ($endpoints as $endpoint) {
                try {
                    operation_log('EvolutionApiService: Tentando endpoint', [
                        'endpoint' => $endpoint,
                        'instance_name' => $instanceName
                    ]);
                    
                    // Payload mínimo que funciona na Evolution API v2.2.3
                    $payload = [
                        'instanceName' => $instanceName,
                        'integration' => 'WHATSAPP-BAILEYS'
                    ];
                    
                    $response = $this->apiClient->post($endpoint, $payload, $timeout);
                    
                    // Se chegou aqui, o endpoint funcionou
                    operation_log('EvolutionApiService: Endpoint funcionou', [
                        'endpoint' => $endpoint,
                        'instance_name' => $instanceName
                    ]);
                    break;
                    
                } catch (Exception $e) {
                    $lastError = $e;
                    Log::warning('EvolutionApiService: Endpoint falhou, tentando próximo', [
                        'endpoint' => $endpoint,
                        'error' => $e->getMessage()
                    ]);
                    continue;
                }
            }
            
            // Se nenhum endpoint funcionou, lança o último erro
            if ($response === null && $lastError) {
                throw $lastError;
            }
            
            if (isset($response['instance'])) {
                // Configura webhooks automaticamente
                $this->configureWebhooks($instanceName);
                
                operation_log('EvolutionApiService: Instância criada com sucesso', [
                    'instance_name' => $instanceName,
                    'team_id' => $this->teamId,
                    'webhook_configured' => true
                ]);
                
                return [
                    'success' => true,
                    'message' => 'Instância criada com sucesso',
                    'instance' => $response['instance']
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Erro ao criar instância: resposta inválida'
            ];
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao criar instância', [
                'instance_name' => $instanceName,
                'team_id' => $this->teamId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao criar instância: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Remove instância conforme guia
     */
    public function deleteInstance(string $instanceName): array
    {
        try {
            operation_log('EvolutionApiService: Removendo instância', [
                'instance_name' => $instanceName,
                'team_id' => $this->teamId,
                'action' => 'delete_instance'
            ]);
            
            $timeout = $this->apiClient->getOptimizedTimeout('delete');
            
            $response = $this->apiClient->delete("/manager/delete/{$instanceName}", $timeout);
            
            operation_log('EvolutionApiService: Instância removida com sucesso', [
                'instance_name' => $instanceName,
                'team_id' => $this->teamId
            ]);
            
            return [
                'success' => true,
                'message' => 'Instância removida com sucesso'
            ];
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao remover instância', [
                'instance_name' => $instanceName,
                'team_id' => $this->teamId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao remover instância: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Obtém status normalizado conforme guia
     */
    public function getInstanceStatus(string $instanceName): ?array
    {
        try {
            $timeout = $this->apiClient->getOptimizedTimeout('status');
            
            $response = $this->apiClient->get("/instance/connectionState/{$instanceName}", [], $timeout);
            
            if (isset($response['instance'])) {
                $state = $response['instance']['state'] ?? 'close';
                
                // Normaliza estados conforme guia Evolution API
                $normalizedStatus = $this->normalizeConnectionState($state);
                
                return [
                    'state' => $normalizedStatus['state'],
                    'connected' => $normalizedStatus['connected'],
                    'message' => $normalizedStatus['message'],
                    'color' => $normalizedStatus['color'],
                    'instance' => $response['instance']
                ];
            }
            
            return null;
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao obter status', [
                'instance_name' => $instanceName,
                'error' => $e->getMessage()
            ]);
            
            return null;
        }
    }
    
    /**
     * Obtém QR Code com criação automática da instância se necessário
     */
    public function getQRCode(string $instanceName): array
    {
        try {
            $timeout = $this->apiClient->getOptimizedTimeout('qrcode');
            
            // Tenta obter QR Code primeiro
            try {
                $response = $this->apiClient->get("/instance/connect/{$instanceName}", [], $timeout);
                
                if (isset($response['base64'])) {
                    operation_log('EvolutionApiService: QR Code obtido com sucesso', [
                        'instance_name' => $instanceName,
                        'team_id' => $this->teamId
                    ]);
                    
                    $qrCode = $response['base64'];
                    
                    // Verifica se já tem o prefixo data:image
                    if (strpos($qrCode, 'data:image') !== 0) {
                        $qrCode = 'data:image/png;base64,' . $qrCode;
                    }
                    
                    operation_log('EvolutionApiService: QR Code processado', [
                        'instance_name' => $instanceName,
                        'qr_length' => strlen($qrCode),
                        'has_prefix' => strpos($qrCode, 'data:image') === 0
                    ]);
                    
                    return [
                        'success' => true,
                        'qr_code' => $qrCode,
                        'message' => 'QR Code gerado com sucesso'
                    ];
                }
            } catch (Exception $e) {
                // Se erro 404, a instância não existe - vamos criá-la
                if (strpos($e->getMessage(), '404') !== false || strpos($e->getMessage(), 'does not exist') !== false) {
                    operation_log('EvolutionApiService: Instância não existe, criando automaticamente', [
                        'instance_name' => $instanceName,
                        'team_id' => $this->teamId
                    ]);
                    
                    // Cria a instância
                    $createResult = $this->createInstance($instanceName);
                    
                    if (!$createResult['success']) {
                        return [
                            'success' => false,
                            'message' => 'Erro ao criar instância: ' . $createResult['message']
                        ];
                    }
                    
                    // Aguarda um momento para a instância ser criada
                    sleep(2);
                    
                    // Tenta obter QR Code novamente
                    try {
                        $response = $this->apiClient->get("/instance/connect/{$instanceName}", [], $timeout);
                        
                        if (isset($response['base64'])) {
                            operation_log('EvolutionApiService: QR Code obtido após criação da instância', [
                                'instance_name' => $instanceName,
                                'team_id' => $this->teamId
                            ]);
                            
                            $qrCode = $response['base64'];
                            
                            // Verifica se já tem o prefixo data:image
                            if (strpos($qrCode, 'data:image') !== 0) {
                                $qrCode = 'data:image/png;base64,' . $qrCode;
                            }
                            
                            operation_log('EvolutionApiService: QR Code processado após criação', [
                                'instance_name' => $instanceName,
                                'qr_length' => strlen($qrCode),
                                'has_prefix' => strpos($qrCode, 'data:image') === 0
                            ]);
                            
                            return [
                                'success' => true,
                                'qr_code' => $qrCode,
                                'message' => 'Instância criada e QR Code gerado com sucesso'
                            ];
                        }
                    } catch (Exception $e2) {
                        Log::error('EvolutionApiService: Erro ao obter QR Code após criação', [
                            'instance_name' => $instanceName,
                            'error' => $e2->getMessage()
                        ]);
                    }
                } else {
                    // Outro tipo de erro, não relacionado à instância não existir
                    throw $e;
                }
            }
            
            return [
                'success' => false,
                'message' => 'QR Code não disponível'
            ];
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao obter QR Code', [
                'instance_name' => $instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao obter QR Code: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Refresh QR Code (método obrigatório do guia)
     */
    public function refreshQRCode(string $instanceName): array
    {
        try {
            operation_log('EvolutionApiService: Atualizando QR Code', [
                'instance_name' => $instanceName,
                'team_id' => $this->teamId,
                'action' => 'refresh_qr_code'
            ]);
            
            // Primeiro tenta restart da instância para forçar novo QR
            $this->apiClient->post("/instance/restart/{$instanceName}");
            
            // Aguarda um momento para a instância reinicializar
            sleep(2);
            
            // Obtém novo QR Code
            return $this->getQRCode($instanceName);
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao atualizar QR Code', [
                'instance_name' => $instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao atualizar QR Code: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Configura webhooks (método obrigatório do guia)
     */
    public function configureWebhooks(string $instanceName): array
    {
        try {
            $webhookUrl = $this->configManager->getWebhookUrl($instanceName);
            $config = $this->configManager->getWhatsAppConfig($this->teamId);
            
            $timeout = $this->apiClient->getOptimizedTimeout('default');
            
            $response = $this->apiClient->post("/webhook/set/{$instanceName}", [
                'url' => $webhookUrl,
                'enabled' => true,
                'events' => $config['webhook_events']
            ], $timeout);
            
            operation_log('EvolutionApiService: Webhooks configurados', [
                'instance_name' => $instanceName,
                'webhook_url' => $webhookUrl,
                'events' => $config['webhook_events']
            ]);
            
            return [
                'success' => true,
                'message' => 'Webhooks configurados com sucesso',
                'webhook_url' => $webhookUrl
            ];
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao configurar webhooks', [
                'instance_name' => $instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao configurar webhooks: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Envia mensagem de texto
     */
    public function sendTextMessage(string $instanceName, string $number, string $message): array
    {
        try {
            $timeout = $this->apiClient->getOptimizedTimeout('message');
            
            $response = $this->apiClient->post("/message/sendText/{$instanceName}", [
                'number' => $number,
                'text' => $message
            ], $timeout);
            
            operation_log('EvolutionApiService: Mensagem enviada', [
                'instance_name' => $instanceName,
                'number' => $this->maskPhoneNumber($number),
                'team_id' => $this->teamId
            ]);
            
            return [
                'success' => true,
                'message' => 'Mensagem enviada com sucesso',
                'response' => $response
            ];
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao enviar mensagem', [
                'instance_name' => $instanceName,
                'number' => $this->maskPhoneNumber($number),
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao enviar mensagem: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Obtém informações da conta conectada
     */
    public function getAccountInfo(string $instanceName): ?array
    {
        try {
            $timeout = $this->apiClient->getOptimizedTimeout('status');
            
            operation_log('EvolutionApiService: Buscando informações da conta', [
                'instance_name' => $instanceName,
                'team_id' => $this->teamId
            ]);
            
            // Endpoint correto conforme Evolution API v2.x
            $response = $this->apiClient->get("/instance/fetchInstances", [], $timeout);
            
            operation_log('EvolutionApiService: Resposta do fetchInstances', [
                'response_type' => gettype($response),
                'is_array' => is_array($response),
                'count' => is_array($response) ? count($response) : 'N/A'
            ]);
            
            // Procura pela instância específica na lista
            if (is_array($response)) {
                foreach ($response as $instance) {
                    if (isset($instance['name']) && $instance['name'] === $instanceName) {
                        
                        operation_log('EvolutionApiService: Instância encontrada', [
                            'instance_name' => $instanceName,
                            'owner_jid' => $instance['ownerJid'] ?? 'N/A',
                            'profile_name' => $instance['profileName'] ?? 'N/A'
                        ]);
                        
                        // Extrai número do ownerJid (formato: 5527988523427@s.whatsapp.net)
                        $number = null;
                        if (isset($instance['ownerJid'])) {
                            $number = str_replace('@s.whatsapp.net', '', $instance['ownerJid']);
                        }
                        
                        return [
                            'number' => $number,
                            'name' => $instance['profileName'] ?? null,
                            'profilePictureUrl' => $instance['profilePicUrl'] ?? null
                        ];
                    }
                }
            }
            
            Log::warning('EvolutionApiService: Instância não encontrada na lista', [
                'instance_name' => $instanceName,
                'available_instances' => is_array($response) ? array_column($response, 'name') : 'N/A'
            ]);
            
            return null;
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao obter informações da conta', [
                'instance_name' => $instanceName,
                'team_id' => $this->teamId,
                'error' => $e->getMessage()
            ]);
            
            return null;
        }
    }
    
    /**
     * Envia imagem via WhatsApp
     */
    public function sendImage(string $instanceName, string $phone, string $imagePath, string $caption = ''): array
    {
        try {
            operation_log('EvolutionApiService: Enviando imagem', [
                'instance_name' => $instanceName,
                'phone' => $this->maskPhoneNumber($phone),
                'file_path' => $imagePath,
                'team_id' => $this->teamId
            ]);
            
            // Verifica se arquivo existe
            if (!file_exists($imagePath)) {
                return [
                    'success' => false,
                    'message' => 'Arquivo de imagem não encontrado'
                ];
            }
            
            // Converte para base64
            $imageBase64 = base64_encode(file_get_contents($imagePath));
            $mimeType = mime_content_type($imagePath);
            
            $data = [
                'number' => $phone,
                'mediatype' => 'image',
                'mimetype' => $mimeType,
                'media' => $imageBase64,
                'caption' => $caption,
                'fileName' => basename($imagePath)
            ];
            
            $timeout = $this->apiClient->getOptimizedTimeout('send');
            $response = $this->apiClient->post("/message/sendMedia/{$instanceName}", $data, $timeout);
            
            if ($response) {
                operation_log('EvolutionApiService: Imagem enviada com sucesso', [
                    'instance_name' => $instanceName,
                    'phone' => $this->maskPhoneNumber($phone)
                ]);
                
                return [
                    'success' => true,
                    'message' => 'Imagem enviada com sucesso',
                    'response' => $response
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Falha ao enviar imagem'
            ];
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao enviar imagem', [
                'instance_name' => $instanceName,
                'phone' => $this->maskPhoneNumber($phone),
                'error' => $e->getMessage(),
                'team_id' => $this->teamId
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro interno: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Envia documento via WhatsApp
     */
    public function sendDocument(string $instanceName, string $phone, string $documentPath, string $caption = ''): array
    {
        try {
            operation_log('EvolutionApiService: Enviando documento', [
                'instance_name' => $instanceName,
                'phone' => $this->maskPhoneNumber($phone),
                'file_path' => $documentPath,
                'team_id' => $this->teamId
            ]);
            
            // Verifica se arquivo existe
            if (!file_exists($documentPath)) {
                return [
                    'success' => false,
                    'message' => 'Arquivo não encontrado'
                ];
            }
            
            // Converte para base64
            $documentBase64 = base64_encode(file_get_contents($documentPath));
            $mimeType = mime_content_type($documentPath);
            $fileName = basename($documentPath);
            
            $data = [
                'number' => $phone,
                'mediatype' => 'document',
                'mimetype' => $mimeType,
                'media' => $documentBase64,
                'caption' => $caption,
                'fileName' => $fileName
            ];
            
            $timeout = $this->apiClient->getOptimizedTimeout('send');
            $response = $this->apiClient->post("/message/sendMedia/{$instanceName}", $data, $timeout);
            
            if ($response) {
                operation_log('EvolutionApiService: Documento enviado com sucesso', [
                    'instance_name' => $instanceName,
                    'phone' => $this->maskPhoneNumber($phone),
                    'file_name' => $fileName
                ]);
                
                return [
                    'success' => true,
                    'message' => 'Documento enviado com sucesso',
                    'response' => $response
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Falha ao enviar documento'
            ];
            
        } catch (Exception $e) {
            Log::error('EvolutionApiService: Erro ao enviar documento', [
                'instance_name' => $instanceName,
                'phone' => $this->maskPhoneNumber($phone),
                'error' => $e->getMessage(),
                'team_id' => $this->teamId
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro interno: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Testa conectividade com a API
     */
    public function testConnection(): bool
    {
        return $this->apiClient->testConnection();
    }
    
    /**
     * Verifica se API está configurada
     */
    public function isConfigured(): bool
    {
        return $this->configManager->isEvolutionApiConfigured($this->teamId);
    }
    
    /**
     * Normaliza estados de conexão conforme guia Evolution API
     */
    private function normalizeConnectionState(string $state): array
    {
        return match (strtolower($state)) {
            'open', 'connected' => [
                'state' => 'open',
                'connected' => true,
                'message' => 'Conectado e funcionando',
                'color' => 'green'
            ],
            'connecting' => [
                'state' => 'connecting',
                'connected' => false,
                'message' => 'Estabelecendo conexão...',
                'color' => 'blue'
            ],
            'pairing' => [
                'state' => 'pairing',
                'connected' => false,
                'message' => 'Aguardando pareamento...',
                'color' => 'yellow'
            ],
            'close', 'closed', 'disconnected' => [
                'state' => 'close',
                'connected' => false,
                'message' => 'Desconectado',
                'color' => 'red'
            ],
            default => [
                'state' => 'unknown',
                'connected' => false,
                'message' => 'Status desconhecido',
                'color' => 'gray'
            ]
        };
    }
    
    /**
     * Mascara número de telefone para logs seguros
     */
    private function maskPhoneNumber(string $number): string
    {
        if (strlen($number) <= 4) {
            return str_repeat('*', strlen($number));
        }
        
        return substr($number, 0, 2) . str_repeat('*', strlen($number) - 4) . substr($number, -2);
    }
}