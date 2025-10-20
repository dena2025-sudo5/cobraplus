<?php

namespace App\Services;

use App\Models\SystemConfiguration;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

/**
 * Serviço especializado para pagamentos de assinatura
 * 
 * Este serviço garante que TODOS os pagamentos de assinatura utilizem
 * exclusivamente as credenciais do tenant ID 1 (administrador global),
 * independentemente do tenant que originou a compra.
 * 
 * Requisitos de segurança e compliance:
 * - Isolamento de credenciais de pagamento
 * - Centralização de configurações no tenant 1
 * - Auditoria completa de transações
 * - Compatibilidade com métodos atuais e futuros
 */
class SubscriptionPaymentService
{
    private const SUPER_ADMIN_TENANT_ID = 1;
    
    private $accessToken;
    private $publicKey;
    private $baseUrl;
    private $isConfigured;
    
    public function __construct()
    {
        $this->initializeCredentials();
        $this->baseUrl = 'https://api.mercadopago.com';
    }
    
    /**
     * Inicializa as credenciais SEMPRE do tenant 1 (super admin)
     * 
     * Esta função garante que independentemente do usuário logado,
     * as credenciais utilizadas serão sempre do administrador global.
     */
    private function initializeCredentials(): void
    {
        try {
            // FORÇA a busca das credenciais do tenant 1 (super admin)
            $this->accessToken = SystemConfiguration::getForTeam(
                self::SUPER_ADMIN_TENANT_ID, 
                'mercado_pago_access_token'
            );
            
            $this->publicKey = SystemConfiguration::getForTeam(
                self::SUPER_ADMIN_TENANT_ID, 
                'mercado_pago_public_key'
            );
            
            $this->isConfigured = !empty($this->accessToken) && !empty($this->publicKey);
            
            // Log de auditoria para compliance
            audit_log('SubscriptionPaymentService: Credenciais inicializadas', [
                'tenant_id_used' => self::SUPER_ADMIN_TENANT_ID,
                'access_token_configured' => !empty($this->accessToken),
                'public_key_configured' => !empty($this->publicKey),
                'service_configured' => $this->isConfigured,
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (Exception $e) {
            $this->isConfigured = false;
            
            Log::error('SubscriptionPaymentService: Erro ao inicializar credenciais', [
                'error' => $e->getMessage(),
                'tenant_id_attempted' => self::SUPER_ADMIN_TENANT_ID,
                'timestamp' => now()->toISOString()
            ]);
        }
    }
    
    /**
     * Verifica se o serviço está configurado com credenciais válidas
     */
    public function isConfigured(): bool
    {
        return $this->isConfigured;
    }
    
    /**
     * Retorna a chave pública para uso no frontend
     * 
     * Sempre retorna a chave do tenant 1 (super admin)
     */
    public function getPublicKey(): ?string
    {
        if (!$this->isConfigured) {
            Log::warning('SubscriptionPaymentService: Tentativa de obter public key sem configuração');
            return null;
        }
        
        return $this->publicKey;
    }
    
    /**
     * Testa a conexão com a API do Mercado Pago
     * 
     * Utiliza as credenciais do tenant 1 para validação
     */
    public function checkConnection(): array
    {
        try {
            if (!$this->isConfigured()) {
                return [
                    'success' => false,
                    'message' => 'Credenciais do Mercado Pago não configuradas para o tenant administrador',
                    'tenant_id' => self::SUPER_ADMIN_TENANT_ID
                ];
            }
            
            $response = Http::timeout(30)->withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ])->get($this->baseUrl . '/v1/payment_methods');
            
            $result = [
                'success' => $response->successful(),
                'message' => $response->successful() 
                    ? 'Conexão com Mercado Pago estabelecida com sucesso (tenant 1)'
                    : 'Erro na conexão: ' . $response->body(),
                'tenant_id' => self::SUPER_ADMIN_TENANT_ID
            ];
            
            // Log de auditoria
            audit_log('SubscriptionPaymentService: Teste de conexão', [
                'success' => $result['success'],
                'tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'response_status' => $response->status(),
                'timestamp' => now()->toISOString()
            ]);
            
            return $result;
            
        } catch (Exception $e) {
            Log::error('SubscriptionPaymentService: Erro na verificação de conexão', [
                'error' => $e->getMessage(),
                'tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'timestamp' => now()->toISOString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro na conexão: ' . $e->getMessage(),
                'tenant_id' => self::SUPER_ADMIN_TENANT_ID
            ];
        }
    }
    
    /**
     * Cria um pagamento de assinatura
     * 
     * SEMPRE utiliza as credenciais do tenant 1, independentemente
     * do tenant que originou a compra.
     * 
     * @param array $paymentData Dados do pagamento
     * @param int $originTenantId ID do tenant que originou a compra (para auditoria)
     * @return array
     */
    public function createSubscriptionPayment(array $paymentData, int $originTenantId): array
    {
        try {
            if (!$this->isConfigured()) {
                throw new Exception('Serviço de pagamento não configurado para o tenant administrador');
            }
            
            // Adiciona metadados para rastreamento
            $paymentData['metadata'] = array_merge(
                $paymentData['metadata'] ?? [],
                [
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                    'origin_tenant_id' => $originTenantId,
                    'payment_type' => 'subscription',
                    'service_version' => '1.0.0',
                    'created_at' => now()->toISOString()
                ]
            );
            
            // Log de auditoria ANTES da criação
            audit_log('SubscriptionPaymentService: Criando pagamento de assinatura', [
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'origin_tenant_id' => $originTenantId,
                'amount' => $paymentData['transaction_amount'] ?? null,
                'payment_method' => $paymentData['payment_method_id'] ?? null,
                'description' => $paymentData['description'] ?? null,
                'timestamp' => now()->toISOString()
            ]);
            
            // Gerar chave de idempotência baseada nos dados do pagamento
            $idempotencyKey = 'sub_' . md5(
                $paymentData['transaction_amount'] . 
                $paymentData['payment_method_id'] . 
                ($paymentData['payer']['email'] ?? '') . 
                $originTenantId . 
                date('Y-m-d')
            );
            
            $response = Http::timeout(60)->retry(3, 1000)->withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json',
                'X-Idempotency-Key' => $idempotencyKey
            ])->post($this->baseUrl . '/v1/payments', $paymentData);
            
            $responseData = $response->json();
            
            // Log de auditoria APÓS a criação
            audit_log('SubscriptionPaymentService: Pagamento criado', [
                'payment_id' => $responseData['id'] ?? null,
                'status' => $responseData['status'] ?? null,
                'payment_method' => $responseData['payment_method_id'] ?? null,
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'origin_tenant_id' => $originTenantId,
                'response_status' => $response->status(),
                'timestamp' => now()->toISOString()
            ]);
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $responseData,
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                    'origin_tenant_id' => $originTenantId
                ];
            }
            
            Log::error('SubscriptionPaymentService: Erro ao criar pagamento', [
                'response_body' => $response->body(),
                'response_data' => $responseData,
                'status' => $response->status(),
                'payment_data_sent' => $paymentData,
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'origin_tenant_id' => $originTenantId,
                'timestamp' => now()->toISOString()
            ]);
            
            // Extrair mensagem de erro da resposta do MP
            $errorMessage = 'Erro ao processar pagamento de assinatura';
            if (isset($responseData['message'])) {
                $errorMessage = $responseData['message'];
            } elseif (isset($responseData['cause'])) {
                $errorMessage = is_array($responseData['cause']) 
                    ? implode(', ', array_column($responseData['cause'], 'description'))
                    : $responseData['cause'];
            } elseif (isset($responseData['error'])) {
                $errorMessage = $responseData['error'];
            }
            
            return [
                'success' => false,
                'message' => $errorMessage,
                'error' => $responseData,
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'origin_tenant_id' => $originTenantId
            ];
            
        } catch (Exception $e) {
            Log::error('SubscriptionPaymentService: Exceção ao criar pagamento', [
                'error' => $e->getMessage(),
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'origin_tenant_id' => $originTenantId,
                'timestamp' => now()->toISOString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro interno: ' . $e->getMessage(),
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'origin_tenant_id' => $originTenantId
            ];
        }
    }
    
    /**
     * Busca informações de um pagamento
     * 
     * Utiliza as credenciais do tenant 1 para consulta
     */
    public function getPayment(string $paymentId, int $originTenantId): array
    {
        try {
            if (!$this->isConfigured()) {
                throw new Exception('Serviço de pagamento não configurado');
            }
            
            $response = Http::timeout(30)->withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ])->get($this->baseUrl . '/v1/payments/' . $paymentId);
            
            // Log de auditoria
            audit_log('SubscriptionPaymentService: Consulta de pagamento', [
                'payment_id' => $paymentId,
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'origin_tenant_id' => $originTenantId,
                'response_status' => $response->status(),
                'timestamp' => now()->toISOString()
            ]);
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Pagamento não encontrado',
                'error' => $response->json(),
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
            ];
            
        } catch (Exception $e) {
            Log::error('SubscriptionPaymentService: Erro ao buscar pagamento', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'origin_tenant_id' => $originTenantId,
                'timestamp' => now()->toISOString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao buscar pagamento: ' . $e->getMessage(),
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
            ];
        }
    }
    
    /**
     * Valida se o webhook é do Mercado Pago com estado tri-state
     * 
     * Implementa validação HMAC SHA-256 conforme documentação oficial 2024
     * 
     * @return string 'valid' | 'expired_signature' | 'invalid'
     */
    public function validateWebhookTriState(array $headers, string $body): string
    {
        try {
            // Buscar assinatura e ID da requisição dos headers
            $signature = $headers['x-signature'] ?? $headers['X-Signature'] ?? null;
            $requestId = $headers['x-request-id'] ?? $headers['X-Request-Id'] ?? null;
            
            // Garantir que signature seja string (pode vir como array)
            if (is_array($signature)) {
                $signature = implode(',', $signature);
            }
            if (is_array($requestId)) {
                $requestId = implode('', $requestId);
            }
            
            if (!$signature || !$requestId) {
                Log::warning('SubscriptionPaymentService: Headers obrigatórios não encontrados', [
                    'has_signature' => !empty($signature),
                    'has_request_id' => !empty($requestId),
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
                ]);
                return 'invalid';
            }
            
            // Parse do body JSON para obter o ID do recurso (pagamento)
            $bodyData = json_decode($body, true);
            $resourceId = null;
            
            // Tentar diferentes formas de obter o ID do recurso
            if (isset($bodyData['data']['id'])) {
                $resourceId = $bodyData['data']['id'];
            } elseif (isset($bodyData['id'])) {
                $resourceId = $bodyData['id'];
            } elseif (isset($bodyData['resource'])) {
                // Formato alternativo de webhook: {"resource": "payment/123456", "topic": "payment"}
                if (strpos($bodyData['resource'], 'payment/') === 0) {
                    $resourceId = str_replace('payment/', '', $bodyData['resource']);
                } else {
                    $resourceId = $bodyData['resource'];
                }
            }
            
            if (!$resourceId) {
                Log::warning('SubscriptionPaymentService: ID do recurso não encontrado no body', [
                    'body_keys' => $bodyData ? array_keys($bodyData) : [],
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
                ]);
                return 'invalid';
            }
            
            // Buscar webhook secret do tenant 1
            $webhookSecret = SystemConfiguration::getForTeam(
                self::SUPER_ADMIN_TENANT_ID, 
                'mercado_pago_webhook_secret'
            );
            
            if (empty($webhookSecret)) {
                Log::error('SubscriptionPaymentService: Webhook secret não configurado', [
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                    'timestamp' => now()->toISOString()
                ]);
                return 'invalid';
            }
            
            // Parse da assinatura no formato: ts=timestamp,v1=signature
            $signatureParts = [];
            foreach (explode(',', $signature) as $part) {
                $keyValue = explode('=', $part, 2);
                if (count($keyValue) === 2) {
                    $signatureParts[trim($keyValue[0])] = trim($keyValue[1]);
                }
            }
            
            if (!isset($signatureParts['ts']) || !isset($signatureParts['v1'])) {
                Log::warning('SubscriptionPaymentService: Formato de assinatura inválido', [
                    'signature_parts' => array_keys($signatureParts),
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
                ]);
                return 'invalid';
            }
            
            // Criar manifest para validação conforme documentação MP
            // CORREÇÃO: usar o ID do recurso (pagamento), não o x-request-id
            $manifest = "id:{$resourceId};request-id:{$requestId};ts:{$signatureParts['ts']};";
            
            // Gerar assinatura esperada usando HMAC SHA-256
            $expectedSignature = hash_hmac('sha256', $manifest, $webhookSecret);
            
            // Comparação segura da assinatura
            $isValidSignature = hash_equals($expectedSignature, $signatureParts['v1']);
            
            if (!$isValidSignature) {
                Log::warning('SubscriptionPaymentService: Assinatura inválida', [
                    'request_id' => $requestId,
                    'resource_id' => $resourceId,
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
                ]);
                return 'invalid';
            }
            
            // Verificar timestamp (máximo 5 minutos de diferença)
            $timestamp = (int) $signatureParts['ts'];
            $currentTime = time();
            $timeDifference = abs($currentTime - $timestamp);
            
            if ($timeDifference > 300) {
                Log::warning('SubscriptionPaymentService: Webhook com assinatura expirada', [
                    'webhook_timestamp' => $timestamp,
                    'current_timestamp' => $currentTime,
                    'difference' => $timeDifference,
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                    'signature_status' => 'expired_but_valid'
                ]);
                return 'expired_signature';
            }
            
            // Log de auditoria para webhook válido
            audit_log('SubscriptionPaymentService: Webhook válido (tri-state)', [
                'request_id' => $requestId,
                'timestamp' => $timestamp,
                'time_difference' => $timeDifference,
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'validation_result' => 'valid'
            ]);
            
            return 'valid';
            
        } catch (Exception $e) {
            Log::error('SubscriptionPaymentService: Erro na validação tri-state de webhook', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'timestamp' => now()->toISOString()
            ]);
            
            return 'invalid';
        }
    }

    /**
     * Valida se o webhook é do Mercado Pago (método legacy para compatibilidade)
     * 
     * Implementa validação HMAC SHA-256 conforme documentação oficial 2024
     */
    public function validateWebhook(array $headers, string $body): bool
    {
        try {
            // Buscar assinatura e ID da requisição dos headers
            $signature = $headers['x-signature'] ?? $headers['X-Signature'] ?? null;
            $requestId = $headers['x-request-id'] ?? $headers['X-Request-Id'] ?? null;
            
            // Garantir que signature seja string (pode vir como array)
            if (is_array($signature)) {
                $signature = implode(',', $signature);
            }
            if (is_array($requestId)) {
                $requestId = implode('', $requestId);
            }
            
            if (!$signature || !$requestId) {
                Log::warning('SubscriptionPaymentService: Headers obrigatórios não encontrados', [
                    'has_signature' => !empty($signature),
                    'has_request_id' => !empty($requestId),
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
                ]);
                return false;
            }
            
            // Buscar webhook secret do tenant 1
            $webhookSecret = SystemConfiguration::getForTeam(
                self::SUPER_ADMIN_TENANT_ID, 
                'mercado_pago_webhook_secret'
            );
            
            if (empty($webhookSecret)) {
                Log::error('SubscriptionPaymentService: Webhook secret não configurado', [
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                    'timestamp' => now()->toISOString()
                ]);
                return false;
            }
            
            // Parse da assinatura no formato: ts=timestamp,v1=signature
            $signatureParts = [];
            foreach (explode(',', $signature) as $part) {
                $keyValue = explode('=', $part, 2);
                if (count($keyValue) === 2) {
                    $signatureParts[trim($keyValue[0])] = trim($keyValue[1]);
                }
            }
            
            if (!isset($signatureParts['ts']) || !isset($signatureParts['v1'])) {
                Log::warning('SubscriptionPaymentService: Formato de assinatura inválido', [
                    'signature_parts' => array_keys($signatureParts),
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
                ]);
                return false;
            }
            
            // Verificar timestamp (máximo 5 minutos de diferença)
            $timestamp = (int) $signatureParts['ts'];
            $currentTime = time();
            if (abs($currentTime - $timestamp) > 300) {
                Log::warning('SubscriptionPaymentService: Webhook expirado', [
                    'webhook_timestamp' => $timestamp,
                    'current_timestamp' => $currentTime,
                    'difference' => abs($currentTime - $timestamp),
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID
                ]);
                return false;
            }
            
            // Criar manifest para validação conforme documentação MP
            $manifest = "id:{$requestId};request-id:{$requestId};ts:{$signatureParts['ts']};";
            
            // Gerar assinatura esperada usando HMAC SHA-256
            $expectedSignature = hash_hmac('sha256', $manifest, $webhookSecret);
            
            // Comparação segura da assinatura
            $isValid = hash_equals($expectedSignature, $signatureParts['v1']);
            
            // Log de auditoria
            Log::info('SubscriptionPaymentService: Validação de webhook', [
                'is_valid' => $isValid,
                'request_id' => $requestId,
                'timestamp' => $timestamp,
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'manifest' => $manifest
            ]);
            
            return $isValid;
            
        } catch (Exception $e) {
            Log::error('SubscriptionPaymentService: Erro na validação de webhook', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                'timestamp' => now()->toISOString()
            ]);
            
            return false;
        }
    }
    
    /**
     * Retorna informações de configuração para auditoria
     */
    public function getConfigurationInfo(): array
    {
        return [
            'service_name' => 'SubscriptionPaymentService',
            'version' => '1.0.0',
            'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
            'is_configured' => $this->isConfigured(),
            'base_url' => $this->baseUrl,
            'timestamp' => now()->toISOString()
        ];
    }

    /**
     * Cria um pagamento PIX e salva no banco
     */
    public function createPixPayment(array $pixData, int $originTenantId): array
    {
        try {
            if (!$this->isConfigured()) {
                throw new Exception('Serviço de pagamento não configurado');
            }

            // Adiciona metadados específicos para PIX
            $pixData['metadata'] = array_merge(
                $pixData['metadata'] ?? [],
                [
                    'payment_tenant_id' => self::SUPER_ADMIN_TENANT_ID,
                    'origin_tenant_id' => $originTenantId,
                    'payment_type' => 'subscription_pix',
                    'service_version' => '1.0.0',
                    'created_at' => now()->toISOString()
                ]
            );

            Log::info('SubscriptionPaymentService: Criando PIX', [
                'amount' => $pixData['transaction_amount'],
                'origin_tenant_id' => $originTenantId,
                'description' => $pixData['description']
            ]);

            // Chave de idempotência para PIX
            $idempotencyKey = 'pix_' . md5(
                $pixData['transaction_amount'] . 
                $pixData['payer']['email'] . 
                $originTenantId . 
                date('Y-m-d-H')
            );

            $response = Http::timeout(60)->retry(3, 1000)->withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json',
                'X-Idempotency-Key' => $idempotencyKey
            ])->post($this->baseUrl . '/v1/payments', $pixData);

            if (!$response->successful()) {
                throw new Exception('Falha na API do Mercado Pago: ' . $response->body());
            }

            $responseData = $response->json();

            Log::info('SubscriptionPaymentService: PIX criado com sucesso', [
                'mp_payment_id' => $responseData['id'],
                'status' => $responseData['status'],
                'qr_code_available' => !empty($responseData['point_of_interaction']['transaction_data']['qr_code'])
            ]);

            return $responseData;

        } catch (Exception $e) {
            Log::error('SubscriptionPaymentService: Erro ao criar PIX', [
                'error' => $e->getMessage(),
                'origin_tenant_id' => $originTenantId
            ]);
            throw $e;
        }
    }

    /**
     * Busca último PIX válido de uma equipe
     */
    public function getValidPixForTeam(int $teamId, int $planId): ?Payment
    {
        return Payment::where('team_id', $teamId)
            ->where('payment_method', 'pix')
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->whereNotNull('qr_code')
            ->whereHas('teamSubscription', function($q) use ($planId) {
                $q->where('plan_id', $planId);
            })
            ->latest()
            ->first();
    }

    /**
     * Salva dados do PIX no banco
     */
    public function savePixData(Payment $payment, array $mpResponse): void
    {
        $qrData = $mpResponse['point_of_interaction']['transaction_data'] ?? null;
        
        if (!$qrData) {
            throw new Exception('Dados de QR Code não encontrados na resposta do Mercado Pago');
        }

        $payment->update([
            'mp_payment_id' => $mpResponse['id'],
            'qr_code' => $qrData['qr_code'],
            'qr_code_base64' => $qrData['qr_code_base64'],
            'status' => $mpResponse['status'],
            'mp_status' => $mpResponse['status'],
            'mp_payment_data' => $mpResponse,
            'expires_at' => isset($mpResponse['date_of_expiration']) 
                ? Carbon::parse($mpResponse['date_of_expiration'])
                : now()->addMinutes(30)
        ]);

        Log::info('SubscriptionPaymentService: Dados PIX salvos', [
            'payment_id' => $payment->id,
            'mp_payment_id' => $mpResponse['id'],
            'has_qr_code' => !empty($qrData['qr_code']),
            'expires_at' => $payment->expires_at
        ]);
    }
}