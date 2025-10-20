<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para Cookie Consent com identificação por IP hash
 * 
 * Gerencia exibição do banner de cookie consent usando identificação por IP hash
 * como fallback quando o cookie não está presente
 */
class CookieConsentMiddleware
{
    /**
     * Verificar se a rota atual é pública e deve mostrar o banner de cookies
     *
     * @param Request $request
     * @return bool
     */
    private function isPublicRoute(Request $request): bool
    {
        $routeName = $request->route()?->getName();
        $path = $request->path();
        
        // Rotas públicas que devem mostrar o banner de cookies
        $publicRoutes = [
            'welcome',           // página inicial
            'terms.show',        // termos de serviço
            'policy.show',       // política de privacidade
        ];
        
        // Verificar por nome da rota
        if ($routeName && in_array($routeName, $publicRoutes)) {
            return true;
        }
        
        // Verificar por path específicos
        $publicPaths = [
            '/',
            'terms-of-service',
            'privacy-policy',
        ];
        
        return in_array($path, $publicPaths);
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            Log::info('CookieConsent Middleware: Verificando status de cookie consent', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'route' => $request->route()?->getName(),
                'ip' => $request->ip()
            ]);

            // Verificar se é uma rota pública que deve mostrar o banner de cookies
            if (!$this->isPublicRoute($request)) {
                Log::info('CookieConsent Middleware: Rota não pública - banner não será exibido', [
                    'route' => $request->route()?->getName(),
                    'path' => $request->path()
                ]);
                
                Inertia::share([
                    'cookieConsent' => [
                        'show_banner' => false
                    ]
                ]);
                
                return $next($request);
            }

            // Verificar se existe cookie de consent
            $hasCookieConsent = $request->cookie('cookie_consent') === '1';
            
            Log::info('CookieConsent Middleware: Status do cookie', [
                'has_cookie_consent' => $hasCookieConsent,
                'cookie_value' => $request->cookie('cookie_consent')
            ]);

            // Se já tem cookie, não precisa mostrar banner
            if ($hasCookieConsent) {
                Log::info('CookieConsent Middleware: Cookie consent encontrado - banner não será exibido');
                
                Inertia::share([
                    'cookieConsent' => [
                        'show_banner' => false
                    ]
                ]);
                
                return $next($request);
            }

            // Criar hash do IP usando a chave da aplicação
            $ipHash = hash_hmac('sha256', $request->ip(), config('app.key'));
            $cacheKey = "cookie_consent_ip_{$ipHash}";
            
            Log::info('CookieConsent Middleware: Verificando cache do IP hash', [
                'ip_hash' => substr($ipHash, 0, 8) . '...', // Log apenas parte do hash por segurança
                'cache_key' => $cacheKey
            ]);

            // Verificar se existe cache para este IP hash
            $hasCacheConsent = Cache::has($cacheKey);
            
            Log::info('CookieConsent Middleware: Status do cache IP', [
                'has_cache_consent' => $hasCacheConsent
            ]);

            // Se tem cache do IP, não precisa mostrar banner
            if ($hasCacheConsent) {
                Log::info('CookieConsent Middleware: Cache de IP encontrado - banner não será exibido');
                
                Inertia::share([
                    'cookieConsent' => [
                        'show_banner' => false
                    ]
                ]);
                
                return $next($request);
            }

            // Se não tem nem cookie nem cache, mostrar banner (apenas em páginas públicas)
            Log::info('CookieConsent Middleware: Nenhum consent encontrado - banner será exibido em página pública');
            
            Inertia::share([
                'cookieConsent' => [
                    'show_banner' => true
                ]
            ]);

        } catch (\Exception $e) {
            // Em caso de erro, não mostrar banner para não quebrar a aplicação
            Log::error('CookieConsent Middleware: Erro ao processar cookie consent', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'ip' => $request->ip()
            ]);
            
            Inertia::share([
                'cookieConsent' => [
                    'show_banner' => false
                ]
            ]);
        }

        return $next($request);
    }
}