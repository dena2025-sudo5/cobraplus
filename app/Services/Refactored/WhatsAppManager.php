<?php

namespace App\Services\Refactored;

use App\Models\Team;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Gerenciador simplificado e focado para WhatsApp
 * 
 * RESOLVE:
 * ✅ Construtor complexo (80+ linhas → 15 linhas)
 * ✅ Múltiplas responsabilidades
 * ✅ Validação de acesso duplicada
 * ✅ Persistência incorreta no banco
 */
class WhatsAppManager
{
    private Team $team;
    private string $instanceName;
    private EvolutionApiService $evolutionApi;
    private ConfigurationManager $configManager;
    
    /**
     * Construtor simplificado - responsabilidade única
     */
    public function __construct(
        Team $team,
        EvolutionApiService $evolutionApi,
        ConfigurationManager $configManager
    ) {
        $this->team = $team;
        $this->evolutionApi = $evolutionApi;
        $this->configManager = $configManager;
        
        // Gera nome dinamicamente (SEM persistir no banco)
        $this->instanceName = $this->configManager->getInstanceName($team);
        
        operation_log('WhatsAppManager: Inicializado', [
            'team_id' => $team->id,
            'instance_name' => $this->instanceName
        ]);
    }
    
    /**
     * Obtém nome da instância (gerado dinamicamente)
     */
    public function getInstanceName(): string
    {
        return $this->instanceName;
    }
    
    /**
     * Obtém status de conexão com validação de acesso
     */
    public function getConnectionStatus(): array
    {
        try {
            // Validação rigorosa de acesso
            if (!$this->validateAccess()) {
                return [
                    'status' => 'error',
                    'connected' => false,
                    'message' => 'Acesso negado'
                ];
            }
            
            $status = $this->evolutionApi->getInstanceStatus($this->instanceName);
            
            if ($status === null) {
                return [
                    'status' => 'unknown',
                    'connected' => false,
                    'message' => 'Status não disponível'
                ];
            }
            
            // Busca informações da conta se conectado
            if ($status['connected'] && $status['state'] === 'open') {
                $accountInfo = $this->evolutionApi->getAccountInfo($this->instanceName);
                if ($accountInfo) {
                    $status['instance_info'] = $accountInfo;
                }
            }
            
            return $status;
            
        } catch (Exception $e) {
            Log::error('WhatsAppManager: Erro ao obter status', [
                'team_id' => $this->team->id,
                'instance_name' => $this->instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'connected' => false,
                'message' => 'Erro ao verificar status'
            ];
        }
    }
    
    /**
     * Inicializa instância com validação completa
     */
    public function initializeInstance(): array
    {
        try {
            if (!$this->validateAccess()) {
                return [
                    'success' => false,
                    'message' => 'Acesso negado',
                    'error_type' => 'access_denied'
                ];
            }
            
            if (!$this->evolutionApi->isConfigured()) {
                return [
                    'success' => false,
                    'message' => 'Evolution API não configurada',
                    'error_type' => 'config_error'
                ];
            }
            
            if (!$this->evolutionApi->testConnection()) {
                return [
                    'success' => false,
                    'message' => 'Servidor WhatsApp indisponível',
                    'error_type' => 'api_unavailable'
                ];
            }
            
            // Verifica se instância já existe
            $status = $this->evolutionApi->getInstanceStatus($this->instanceName);
            
            if ($status !== null) {
                return $this->handleExistingInstance($status);
            }
            
            // Cria nova instância
            return $this->createNewInstance();
            
        } catch (Exception $e) {
            Log::error('WhatsAppManager: Erro ao inicializar', [
                'team_id' => $this->team->id,
                'instance_name' => $this->instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro interno ao inicializar WhatsApp',
                'error_type' => 'internal_error'
            ];
        }
    }
    
    /**
     * Obtém QR Code com validação
     */
    public function getQrCode(): array
    {
        try {
            if (!$this->validateAccess()) {
                return [
                    'success' => false,
                    'message' => 'Acesso negado'
                ];
            }
            
            return $this->evolutionApi->getQRCode($this->instanceName);
            
        } catch (Exception $e) {
            Log::error('WhatsAppManager: Erro ao obter QR Code', [
                'team_id' => $this->team->id,
                'instance_name' => $this->instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao obter QR Code: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Desconecta e limpa dados
     */
    public function disconnect(): array
    {
        try {
            if (!$this->validateAccess()) {
                return [
                    'success' => false,
                    'message' => 'Acesso negado'
                ];
            }
            
            $result = $this->evolutionApi->deleteInstance($this->instanceName);
            
            if ($result['success']) {
                // Limpeza automática de dados (sem persistência no banco)
                $this->clearLocalData();
                
                operation_log('WhatsAppManager: Desconectado com sucesso', [
                    'team_id' => $this->team->id,
                    'instance_name' => $this->instanceName
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            Log::error('WhatsAppManager: Erro ao desconectar', [
                'team_id' => $this->team->id,
                'instance_name' => $this->instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao desconectar: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Envia mensagem de texto
     */
    public function sendTextMessage(string $number, string $message): array
    {
        try {
            if (!$this->validateAccess()) {
                return [
                    'success' => false,
                    'message' => 'Acesso negado'
                ];
            }
            
            // Formata número se necessário
            $formattedNumber = $this->formatPhoneNumber($number);
            if (!$formattedNumber) {
                return [
                    'success' => false,
                    'message' => 'Número de telefone inválido'
                ];
            }
            
            return $this->evolutionApi->sendTextMessage($this->instanceName, $formattedNumber, $message);
            
        } catch (Exception $e) {
            Log::error('WhatsAppManager: Erro ao enviar mensagem', [
                'team_id' => $this->team->id,
                'instance_name' => $this->instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao enviar mensagem: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Envia imagem via WhatsApp
     */
    public function sendImage(string $number, string $imagePath, string $caption = ''): array
    {
        try {
            if (!$this->validateAccess()) {
                return [
                    'success' => false,
                    'message' => 'Acesso negado'
                ];
            }
            
            // Formata número se necessário
            $formattedNumber = $this->formatPhoneNumber($number);
            if (!$formattedNumber) {
                return [
                    'success' => false,
                    'message' => 'Número de telefone inválido'
                ];
            }
            
            return $this->evolutionApi->sendImage($this->instanceName, $formattedNumber, $imagePath, $caption);
            
        } catch (Exception $e) {
            Log::error('WhatsAppManager: Erro ao enviar imagem', [
                'team_id' => $this->team->id,
                'instance_name' => $this->instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao enviar imagem: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Envia documento via WhatsApp
     */
    public function sendDocument(string $number, string $documentPath, string $caption = ''): array
    {
        try {
            if (!$this->validateAccess()) {
                return [
                    'success' => false,
                    'message' => 'Acesso negado'
                ];
            }
            
            // Formata número se necessário
            $formattedNumber = $this->formatPhoneNumber($number);
            if (!$formattedNumber) {
                return [
                    'success' => false,
                    'message' => 'Número de telefone inválido'
                ];
            }
            
            return $this->evolutionApi->sendDocument($this->instanceName, $formattedNumber, $documentPath, $caption);
            
        } catch (Exception $e) {
            Log::error('WhatsAppManager: Erro ao enviar documento', [
                'team_id' => $this->team->id,
                'instance_name' => $this->instanceName,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao enviar documento: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Validação rigorosa de acesso
     */
    private function validateAccess(): bool
    {
        return $this->configManager->validateTenantAccess($this->team, $this->instanceName);
    }
    
    /**
     * Trata instância existente
     */
    private function handleExistingInstance(array $status): array
    {
        $state = $status['state'];
        
        if ($state === 'open') {
            return [
                'success' => true,
                'message' => 'WhatsApp já está conectado!',
                'status' => 'connected',
                'instance_info' => $status
            ];
        }
        
        // Precisa de QR Code
        $qrResult = $this->evolutionApi->getQRCode($this->instanceName);
        
        if ($qrResult['success']) {
            $message = match ($state) {
                'connecting' => 'QR Code obtido! Escaneie para completar a conexão.',
                'pairing' => 'Aguardando pareamento. Confirme no seu celular.',
                default => 'QR Code gerado! Escaneie com seu WhatsApp.'
            };
            
            return [
                'success' => true,
                'message' => $message,
                'status' => 'needs_qr',
                'qr_code' => $qrResult['qr_code'],
                'connection_state' => $state
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Erro ao obter QR Code: ' . ($qrResult['message'] ?? 'Erro desconhecido'),
            'error_type' => 'qr_error'
        ];
    }
    
    /**
     * Cria nova instância
     */
    private function createNewInstance(): array
    {
        $result = $this->evolutionApi->createInstance($this->instanceName);
        
        if (!$result['success']) {
            return [
                'success' => false,
                'message' => 'Falha ao criar instância: ' . ($result['message'] ?? 'Erro desconhecido'),
                'error_type' => 'creation_error'
            ];
        }
        
        // Aguarda inicialização
        sleep(2);
        
        // Verifica status da nova instância
        $status = $this->evolutionApi->getInstanceStatus($this->instanceName);
        
        if ($status && $status['state'] === 'open') {
            return [
                'success' => true,
                'message' => 'WhatsApp conectado com sucesso!',
                'status' => 'connected',
                'instance_info' => $status
            ];
        }
        
        // Obtém QR Code para nova instância
        $qrResult = $this->evolutionApi->getQRCode($this->instanceName);
        
        if ($qrResult['success']) {
            return [
                'success' => true,
                'message' => 'Instância criada! QR Code gerado com sucesso.',
                'status' => 'connecting',
                'qr_code' => $qrResult['qr_code']
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Instância criada mas erro ao gerar QR Code',
            'error_type' => 'qr_error'
        ];
    }
    
    /**
     * Formata número de telefone
     */
    private function formatPhoneNumber(string $number): ?string
    {
        // Se já está formatado, retorna
        if (str_contains($number, '@s.whatsapp.net')) {
            return $number;
        }
        
        // Remove caracteres não numéricos
        $cleaned = preg_replace('/[^0-9]/', '', $number);
        
        // Remove zero inicial se presente
        if (strlen($cleaned) === 11 && substr($cleaned, 0, 1) === '0') {
            $cleaned = substr($cleaned, 1);
        }
        
        // Adiciona código do Brasil se necessário
        if (strlen($cleaned) === 10 || strlen($cleaned) === 11) {
            $cleaned = '55' . $cleaned;
        }
        
        // Valida tamanho mínimo
        if (strlen($cleaned) < 12) {
            return null;
        }
        
        return $cleaned . '@s.whatsapp.net';
    }
    
    /**
     * Limpeza automática de dados (sem persistência)
     */
    private function clearLocalData(): void
    {
        // Como não persistimos mais dados no banco, apenas limpa cache
        $this->configManager->invalidateCache('whatsapp', $this->team->id);
        
        operation_log('WhatsAppManager: Dados locais limpos', [
            'team_id' => $this->team->id,
            'instance_name' => $this->instanceName
        ]);
    }
}