<?php

namespace App\Http\Controllers\Refactored;

use App\Http\Controllers\Controller;
use App\Services\Refactored\WhatsAppManager;
use App\Services\Refactored\ConfigurationManager;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * AdminController refatorado usando nova arquitetura 10/10
 * 
 * MELHORIAS:
 * ✅ Injeção de dependência limpa
 * ✅ Responsabilidade única
 * ✅ Logs seguros
 * ✅ Tratamento de erros robusto
 * ✅ Validação rigorosa de acesso
 */
class RefactoredAdminController extends Controller
{
    private ?WhatsAppManager $whatsAppManager = null;
    private ConfigurationManager $configManager;
    
    public function __construct(ConfigurationManager $configManager)
    {
        $this->configManager = $configManager;
    }
    
    /**
     * Inicializa o WhatsAppManager quando necessário
     */
    private function getWhatsAppManager(): WhatsAppManager
    {
        if (!$this->whatsAppManager && auth()->check() && auth()->user()->currentTeam) {
            $this->whatsAppManager = app()->makeWith(WhatsAppManager::class, [
                'team' => auth()->user()->currentTeam
            ]);
        }
        
        if (!$this->whatsAppManager) {
            throw new \Exception('WhatsAppManager não pôde ser inicializado');
        }
        
        return $this->whatsAppManager;
    }
    
    /**
     * Página principal do WhatsApp com nova arquitetura
     */
    public function whatsapp(): InertiaResponse
    {
        try {
            // Verifica configuração da Evolution API (configurações globais)
            $hasGlobalConfig = $this->configManager->isEvolutionApiConfigured(1);
            
            if (!$hasGlobalConfig) {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => false,
                    'connectionStatus' => 'not_configured',
                    'instanceName' => $this->getWhatsAppManager()->getInstanceName(),
                    'error' => 'Evolution API não configurada'
                ]);
            }
            
            // Obtém status da conexão
            $status = $this->getWhatsAppManager()->getConnectionStatus();
            
            Log::info('RefactoredAdminController: Status WhatsApp obtido', [
                'team_id' => auth()->user()->currentTeam->id,
                'status' => $status['state'] ?? $status['status'] ?? 'unknown',
                'connected' => $status['connected']
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => $status['state'] ?? $status['status'] ?? 'unknown',
                'connected' => $status['connected'],
                'message' => $status['message'],
                'accountInfo' => $status['instance_info'] ?? null,
                'instanceName' => $this->getWhatsAppManager()->getInstanceName()
            ]);
            
        } catch (\Exception $e) {
            Log::error('RefactoredAdminController: Erro ao carregar WhatsApp', [
                'team_id' => auth()->user()->currentTeam->id,
                'error' => $e->getMessage()
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => false,
                'connectionStatus' => 'error',
                'error' => 'Erro ao verificar configurações: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Testa conexão do WhatsApp
     */
    public function testWhatsAppConnection(Request $request)
    {
        try {
            Log::info('RefactoredAdminController: Testando conexão WhatsApp', [
                'team_id' => auth()->user()->currentTeam->id,
                'instance_name' => $this->getWhatsAppManager()->getInstanceName()
            ]);
            
            $status = $this->getWhatsAppManager()->getConnectionStatus();
            
            // Se é requisição Inertia, SEMPRE retorna Inertia (não JSON)
            $isInertiaRequest = $request->header('X-Inertia');
            
            // Se NÃO é Inertia E é AJAX (como do Configurations.vue), retorna JSON
            if (!$isInertiaRequest && ($request->expectsJson() || $request->ajax())) {
                if ($status['connected']) {
                    return new JsonResponse([
                        'success' => true,
                        'message' => $status['message'] ?? 'Conexão WhatsApp funcionando',
                        'status' => $status['state'] ?? $status['status'] ?? 'connected',
                        'connected' => true,
                        'account_info' => $status['instance_info'] ?? null
                    ]);
                } else {
                    return new JsonResponse([
                        'success' => false,
                        'message' => $status['message'] ?? 'Erro na conexão WhatsApp',
                        'status' => $status['state'] ?? $status['status'] ?? 'error',
                        'connected' => false
                    ]);
                }
            }
            
            // Para navegação Inertia, retorna Inertia
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => $status['state'] ?? $status['status'] ?? 'unknown',
                'connected' => $status['connected'],
                'message' => $status['message'],
                'accountInfo' => $status['instance_info'] ?? null,
                'instanceName' => $this->getWhatsAppManager()->getInstanceName()
            ])->with('success', 'Teste de conexão realizado! Status: ' . ($status['message'] ?? 'N/A'));
            
        } catch (\Exception $e) {
            Log::error('RefactoredAdminController: Erro no teste de conexão', [
                'team_id' => auth()->user()->currentTeam->id,
                'error' => $e->getMessage()
            ]);
            
            // Verifica se é Inertia
            $isInertiaRequest = $request->header('X-Inertia');
            
            // Se NÃO é Inertia E é AJAX, retorna JSON de erro
            if (!$isInertiaRequest && ($request->expectsJson() || $request->ajax())) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erro no teste: ' . $e->getMessage(),
                    'status' => 'error',
                    'connected' => false
                ], 500);
            }
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error'
            ])->with('error', 'Erro no teste: ' . $e->getMessage());
        }
    }
    
    /**
     * Inicializa WhatsApp (método para nova arquitetura)
     */
    public function initializeWhatsApp(): InertiaResponse
    {
        try {
            Log::info('RefactoredAdminController: Inicializando WhatsApp', [
                'team_id' => auth()->user()->currentTeam->id,
                'instance_name' => $this->getWhatsAppManager()->getInstanceName()
            ]);
            
            $result = $this->getWhatsAppManager()->initializeInstance();
            
            if ($result['success']) {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => true,
                    'connectionStatus' => 'initialized',
                    'instanceName' => $this->getWhatsAppManager()->getInstanceName()
                ])->with('success', $result['message']);
            }
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error',
                'instanceName' => $this->getWhatsAppManager()->getInstanceName()
            ])->with('error', $result['message']);
            
        } catch (\Exception $e) {
            Log::error('RefactoredAdminController: Erro ao inicializar WhatsApp', [
                'team_id' => auth()->user()->currentTeam->id,
                'error' => $e->getMessage()
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error'
            ])->with('error', 'Erro interno: ' . $e->getMessage());
        }
    }
    
    /**
     * Gera QR Code
     */
    public function generateQRCode(): InertiaResponse
    {
        try {
            Log::info('RefactoredAdminController: Gerando QR Code', [
                'team_id' => auth()->user()->currentTeam->id,
                'instance_name' => $this->getWhatsAppManager()->getInstanceName()
            ]);
            
            // Verifica status da conexão antes de gerar QR
            $status = $this->getWhatsAppManager()->getConnectionStatus();
            
            Log::info('RefactoredAdminController: Status verificado antes de gerar QR', [
                'status' => $status['status'] ?? 'unknown',
                'connected' => $status['connected'] ?? false,
                'message' => $status['message'] ?? 'sem mensagem'
            ]);
            
            // Se o status é desconhecido ou erro, precisa inicializar primeiro
            if (isset($status['status']) && in_array($status['status'], ['unknown', 'error'])) {
                Log::warning('RefactoredAdminController: Instância não está pronta para gerar QR Code', [
                    'team_id' => auth()->user()->currentTeam->id,
                    'instance_name' => $this->getWhatsAppManager()->getInstanceName(),
                    'status' => $status
                ]);
                
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => true,
                    'connectionStatus' => $status['status'] ?? 'unknown',
                    'connected' => false,
                    'message' => $status['message'] ?? 'Status não disponível',
                    'instanceName' => $this->getWhatsAppManager()->getInstanceName()
                ])->with('error', 'A instância WhatsApp não está disponível. Por favor, aguarde alguns instantes e tente novamente, ou inicialize a conexão primeiro.');
            }
            
            // Tenta obter o QR Code
            $qrResult = $this->getWhatsAppManager()->getQrCode();
            
            if ($qrResult['success'] && isset($qrResult['qr_code'])) {
                $qrCodeFormatted = $this->formatQRCodeForDisplay($qrResult['qr_code']);
                
                return Inertia::render('Admin/WhatsApp', [
                    'qrCode' => $qrCodeFormatted,
                    'hasGlobalConfig' => true,
                    'connectionStatus' => 'needs_qr',
                    'instanceName' => $this->getWhatsAppManager()->getInstanceName()
                ])->with('success', 'QR Code gerado! Escaneie com seu WhatsApp.');
            }
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error',
                'message' => $qrResult['message'] ?? 'Erro ao gerar QR Code',
                'instanceName' => $this->getWhatsAppManager()->getInstanceName()
            ])->with('error', $qrResult['message'] ?? 'Erro ao gerar QR Code. Tente novamente.');
            
        } catch (\Exception $e) {
            Log::error('RefactoredAdminController: Erro ao gerar QR Code', [
                'team_id' => auth()->user()->currentTeam->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error',
                'message' => 'Erro interno ao gerar QR Code'
            ])->with('error', 'Erro interno: ' . $e->getMessage());
        }
    }
    
    /**
     * Polling para QR Code (JSON response)
     */
    public function getQRCodePolling(): JsonResponse
    {
        try {
            // CORREÇÃO DO BUG: Verificar status antes de polling
            $status = $this->getWhatsAppManager()->getConnectionStatus();
            
            if (!$status['connected'] && $status['status'] === 'error') {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'WhatsApp desconectado. Polling interrompido.',
                    'error_type' => 'disconnected'
                ]);
            }
            
            $qrResult = $this->getWhatsAppManager()->getQrCode();
            
            if ($qrResult['success'] && isset($qrResult['qr_code'])) {
                $qrCodeFormatted = $this->formatQRCodeForDisplay($qrResult['qr_code']);
                
                return new JsonResponse([
                    'success' => true,
                    'has_qr_code' => true,
                    'qr_code' => $qrCodeFormatted,
                    'message' => 'QR Code disponível',
                    'timestamp' => now()->toISOString()
                ]);
            }
            
            // Verifica se está conectado
            $status = $this->getWhatsAppManager()->getConnectionStatus();
            if ($status['connected']) {
                return new JsonResponse([
                    'success' => true,
                    'has_qr_code' => false,
                    'connected' => true,
                    'message' => 'WhatsApp já conectado!',
                    'timestamp' => now()->toISOString()
                ]);
            }
            
            return new JsonResponse([
                'success' => false,
                'has_qr_code' => false,
                'message' => $qrResult['message'] ?? 'QR Code não disponível',
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            Log::error('RefactoredAdminController: Erro no polling QR Code', [
                'team_id' => auth()->user()->currentTeam->id,
                'error' => $e->getMessage()
            ]);
            
            return new JsonResponse([
                'success' => false,
                'has_qr_code' => false,
                'message' => 'Erro interno: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Verifica status da conexão (JSON response)
     */
    public function checkConnectionStatus(): JsonResponse
    {
        try {
            $status = $this->getWhatsAppManager()->getConnectionStatus();
            
            return new JsonResponse([
                'success' => true,
                'status' => $status['state'] ?? $status['status'] ?? 'unknown',
                'connected' => $status['connected'],
                'message' => $status['message'],
                'color' => $status['color'] ?? 'gray',
                'instance_info' => $status['instance_info'] ?? null,
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            Log::error('RefactoredAdminController: Erro ao verificar status', [
                'team_id' => auth()->user()->currentTeam->id,
                'error' => $e->getMessage()
            ]);
            
            return new JsonResponse([
                'success' => false,
                'status' => 'error',
                'connected' => false,
                'message' => 'Erro ao verificar status: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Desconecta WhatsApp
     */
    public function disconnectWhatsApp(): InertiaResponse
    {
        try {
            Log::info('RefactoredAdminController: Desconectando WhatsApp', [
                'team_id' => auth()->user()->currentTeam->id,
                'instance_name' => $this->getWhatsAppManager()->getInstanceName()
            ]);
            
            $result = $this->getWhatsAppManager()->disconnect();
            
            if ($result['success']) {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => true,
                    'connectionStatus' => 'disconnected',
                    'connected' => false,
                    'instanceName' => $this->getWhatsAppManager()->getInstanceName()
                ])->with('success', $result['message']);
            }
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error',
                'instanceName' => $this->getWhatsAppManager()->getInstanceName()
            ])->with('error', $result['message']);
            
        } catch (\Exception $e) {
            Log::error('RefactoredAdminController: Erro ao desconectar WhatsApp', [
                'team_id' => auth()->user()->currentTeam->id,
                'error' => $e->getMessage()
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error'
            ])->with('error', 'Erro interno: ' . $e->getMessage());
        }
    }
    
    /**
     * Envia mensagem de teste
     */
    public function sendTestMessage(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'phone' => 'required|string',
                'text' => 'required|string|max:1000'
            ]);
            
            $result = $this->getWhatsAppManager()->sendTextMessage(
                $request->input('phone'),
                $request->input('text')
            );
            
            return new JsonResponse([
                'success' => $result['success'],
                'message' => $result['message']
            ]);
            
        } catch (\Exception $e) {
            Log::error('RefactoredAdminController: Erro ao enviar mensagem de teste', [
                'team_id' => auth()->user()->currentTeam->id,
                'error' => $e->getMessage()
            ]);
            
            return new JsonResponse([
                'success' => false,
                'message' => 'Erro interno: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Envia arquivo de teste
     */
    public function sendTestFile(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'phone' => 'required|string',
                'file' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx,txt|max:5120', // 5MB
                'caption' => 'nullable|string|max:500'
            ]);
            
            $file = $request->file('file');
            $extension = strtolower($file->getClientOriginalExtension());
            
            // Define o tipo de arquivo e método a usar
            $imageExtensions = ['jpg', 'jpeg', 'png'];
            $documentExtensions = ['pdf', 'doc', 'docx', 'txt'];
            
            $whatsAppManager = $this->getWhatsAppManager();
            
            if (in_array($extension, $imageExtensions)) {
                // Envia como imagem
                $result = $whatsAppManager->sendImage(
                    $request->input('phone'),
                    $file->getPathname(),
                    $request->input('caption', '')
                );
            } elseif (in_array($extension, $documentExtensions)) {
                // Envia como documento
                $result = $whatsAppManager->sendDocument(
                    $request->input('phone'),
                    $file->getPathname(),
                    $request->input('caption', '')
                );
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Tipo de arquivo não suportado: ' . $extension
                ]);
            }
            
            return new JsonResponse([
                'success' => $result['success'],
                'message' => $result['message']
            ]);
            
        } catch (\Exception $e) {
            Log::error('RefactoredAdminController: Erro ao enviar arquivo de teste', [
                'team_id' => auth()->user()->currentTeam->id,
                'error' => $e->getMessage()
            ]);
            
            return new JsonResponse([
                'success' => false,
                'message' => 'Erro interno: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Formata QR Code para exibição no frontend
     */
    private function formatQRCodeForDisplay(string $qrCode): string
    {
        // Remove prefixos desnecessários e adiciona o prefixo correto
        $cleanQrCode = str_replace([
            'data:image/png;base64,',
            'data:image/jpeg;base64,',
            'data:image/jpg;base64,'
        ], '', $qrCode);
        
        // Limpa whitespace
        $cleanQrCode = trim($cleanQrCode);
        
        // Adiciona prefixo padrão para PNG
        return 'data:image/png;base64,' . $cleanQrCode;
    }
}