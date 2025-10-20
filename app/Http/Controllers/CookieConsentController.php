<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Http\JsonResponse;

/**
 * Controller para gerenciar Cookie Consent
 * 
 * Responsável por processar aceites de cookie consent e armazenar
 * tanto em cookies quanto em cache baseado no hash do IP
 */
class CookieConsentController extends Controller
{
    /**
     * Processa o aceite do cookie consent
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function accept(Request $request): JsonResponse
    {
        try {
            // Log da tentativa de aceite
            Log::info('CookieConsent: Processando aceite de cookie consent', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'timestamp' => now()->toDateTimeString(),
                'user_id' => auth()->check() ? auth()->id() : null,
                'user_email' => auth()->check() ? auth()->user()->email : null
            ]);

            // Validar CSRF token (já feito automaticamente pelo middleware web)
            $request->validate([], [], [
                '_token' => 'Token CSRF'
            ]);

            // Criar hash do IP usando a chave da aplicação
            $ipHash = hash_hmac('sha256', $request->ip(), config('app.key'));
            $cacheKey = "cookie_consent_ip_{$ipHash}";
            
            // TTL de 365 dias em segundos
            $ttlSeconds = 31536000; // 365 * 24 * 60 * 60

            Log::info('CookieConsent: Salvando consent', [
                'ip_hash' => substr($ipHash, 0, 8) . '...', // Log apenas parte do hash por segurança
                'cache_key' => $cacheKey,
                'ttl_seconds' => $ttlSeconds,
                'ttl_days' => $ttlSeconds / 86400
            ]);

            // Salvar no cache com TTL de 365 dias
            Cache::put($cacheKey, true, $ttlSeconds);

            // Verificar se o cache foi salvo corretamente
            if (!Cache::has($cacheKey)) {
                Log::error('CookieConsent: Falha ao salvar no cache', [
                    'cache_key' => $cacheKey,
                    'ip' => $request->ip()
                ]);
                
                return Response::json([
                    'success' => false,
                    'message' => 'Erro interno ao processar aceite'
                ], 500);
            }

            // Criar resposta JSON de sucesso conforme especificação
            $response = Response::json([
                'success' => true
            ]);

            // Adicionar cookie com configurações de segurança
            $response->cookie(
                'cookie_consent',                    // nome
                '1',                                 // valor
                $ttlSeconds / 60,                    // tempo em minutos (TTL de 365 dias)
                '/',                                 // path
                null,                                // domain (null = auto)
                config('session.secure'),            // secure (usar configuração da sessão)
                true,                                // httpOnly
                false,                               // raw
                'Lax'                                // sameSite
            );

            // Log de sucesso para auditoria
            Log::info('CookieConsent: Aceite processado com sucesso', [
                'ip' => $request->ip(),
                'ip_hash' => substr($ipHash, 0, 8) . '...',
                'cache_saved' => Cache::has($cacheKey),
                'cookie_settings' => [
                    'name' => 'cookie_consent',
                    'value' => '1',
                    'ttl_minutes' => $ttlSeconds / 60,
                    'secure' => config('session.secure'),
                    'httpOnly' => true,
                    'sameSite' => 'Lax'
                ],
                'user_id' => auth()->check() ? auth()->id() : null,
                'timestamp' => now()->toDateTimeString()
            ]);

            return $response;

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('CookieConsent: Erro de validação', [
                'ip' => $request->ip(),
                'errors' => $e->errors(),
                'input' => $request->all()
            ]);

            return Response::json([
                'success' => false,
                'message' => 'Dados inválidos',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            Log::error('CookieConsent: Erro inesperado ao processar aceite', [
                'ip' => $request->ip(),
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
                'user_id' => auth()->check() ? auth()->id() : null,
                'user_agent' => $request->userAgent()
            ]);

            return Response::json([
                'success' => false,
                'message' => 'Erro interno do servidor'
            ], 500);
        }
    }
}