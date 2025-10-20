<?php

namespace App\Services;

use App\Models\SystemConfiguration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class MercadoPagoService
{
    private $accessToken;
    private $publicKey;
    private $baseUrl;
    
    public function __construct()
    {
        $this->accessToken = SystemConfiguration::get('mercado_pago_access_token');
        $this->publicKey = SystemConfiguration::get('mercado_pago_public_key');
        $this->baseUrl = 'https://api.mercadopago.com';
    }
    
    /**
     * Verifica se as credenciais estão configuradas
     */
    public function isConfigured(): bool
    {
        return !empty($this->accessToken) && !empty($this->publicKey);
    }
    
    /**
     * Testa a conexão com a API do Mercado Pago
     */
    public function checkConnection(): array
    {
        try {
            if (!$this->isConfigured()) {
                return [
                    'success' => false,
                    'message' => 'Credenciais do Mercado Pago não configuradas'
                ];
            }
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ])->get($this->baseUrl . '/v1/account/settings');
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Conexão com Mercado Pago estabelecida com sucesso'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Erro na conexão: ' . $response->body()
            ];
            
        } catch (Exception $e) {
            Log::error('MercadoPagoService: Erro na verificação de conexão', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro na conexão: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Cria uma preferência de pagamento
     */
    public function createPaymentPreference(array $items, array $payer, string $externalReference): array
    {
        try {
            $preferenceData = [
                'items' => $items,
                'payer' => $payer,
                'external_reference' => $externalReference,
                'back_urls' => [
                    'success' => route('payment.success'),
                    'failure' => route('payment.error'),
                    'pending' => route('payment.success')
                ],
                'auto_return' => 'approved',
                'notification_url' => route('payment.webhook')
            ];
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ])->post($this->baseUrl . '/checkout/preferences', $preferenceData);
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }
            
            Log::error('MercadoPagoService: Erro ao criar preferência', [
                'response' => $response->body(),
                'status' => $response->status()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao criar preferência de pagamento',
                'error' => $response->json()
            ];
            
        } catch (Exception $e) {
            Log::error('MercadoPagoService: Exceção ao criar preferência', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro interno: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Cria um pagamento direto (cartão ou PIX)
     */
    public function createPayment(array $paymentData): array
    {
        try {
            // Gerar chave de idempotência baseada nos dados do pagamento
            $idempotencyKey = 'pay_' . md5(
                ($paymentData['transaction_amount'] ?? '') . 
                ($paymentData['payment_method_id'] ?? '') . 
                ($paymentData['payer']['email'] ?? '') . 
                date('Y-m-d-H')
            );
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json',
                'X-Idempotency-Key' => $idempotencyKey
            ])->post($this->baseUrl . '/v1/payments', $paymentData);
            
            $responseData = $response->json();
            
            audit_log('MercadoPagoService: Pagamento criado', [
                'payment_id' => $responseData['id'] ?? null,
                'status' => $responseData['status'] ?? null,
                'payment_method' => $responseData['payment_method_id'] ?? null
            ]);
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $responseData
                ];
            }
            
            Log::error('MercadoPagoService: Erro ao criar pagamento', [
                'response' => $response->body(),
                'status' => $response->status()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao processar pagamento',
                'error' => $responseData
            ];
            
        } catch (Exception $e) {
            Log::error('MercadoPagoService: Exceção ao criar pagamento', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro interno: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Busca informações de um pagamento
     */
    public function getPayment(string $paymentId): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ])->get($this->baseUrl . '/v1/payments/' . $paymentId);
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Pagamento não encontrado',
                'error' => $response->json()
            ];
            
        } catch (Exception $e) {
            Log::error('MercadoPagoService: Erro ao buscar pagamento', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao buscar pagamento: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Retorna a chave pública para uso no frontend
     */
    public function getPublicKey(): ?string
    {
        return $this->publicKey;
    }
    
    /**
     * Valida se o webhook é do Mercado Pago
     */
    public function validateWebhook(array $headers, string $body): bool
    {
        // Implementar validação de assinatura se necessário
        // Por enquanto, validação básica
        return isset($headers['x-signature']) || isset($headers['X-Signature']);
    }
}