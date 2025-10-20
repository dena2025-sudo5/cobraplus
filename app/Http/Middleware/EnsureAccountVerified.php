<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class EnsureAccountVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Verificar se usuário está autenticado
        if (!auth()->check()) {
            return $next($request);
        }

        /** @var User $user */
        $user = auth()->user();

        // Super admin bypass: permitir acesso sem verificação
        if ($user->hasRole('super-admin')) {
            return $next($request);
        }

        // Rotas que não precisam de verificação
        $excludedRoutes = [
            'logout',
            'verification.*',
            'user-profile-information.update',
            'user-password.update',
            'current-user-photo.update',
            'current-user-photo.destroy',
        ];

        // Verificar se rota está excluída
        foreach ($excludedRoutes as $pattern) {
            if ($request->routeIs($pattern)) {
                return $next($request);
            }
        }

        // Se usuário não está totalmente verificado, redirecionar
        if (!$user->isFullyVerified()) {
            // 🔒 LOG DE SEGURANÇA: Acesso bloqueado a área protegida
            Log::warning('SECURITY: Unverified user blocked from accessing protected route', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'verification_status' => $user->verification_status,
                'whatsapp_verified_at' => $user->whatsapp_verified_at,
                'email_verified_at' => $user->email_verified_at,
                'is_fully_verified' => $user->isFullyVerified(),
                'blocked_route' => $request->route()?->getName(),
                'blocked_url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toDateTimeString(),
            ]);

            // Determinar próximo passo
            if ($user->verification_status === 'unverified' || 
                $user->verification_status === 'whatsapp_pending') {
                
                return redirect()->route('verification.whatsapp.show')
                    ->with('message', 'Por favor, complete a verificação do seu WhatsApp para continuar.');
            }
            
            if ($user->verification_status === 'email_pending') {
                return redirect()->route('verification.email.show')
                    ->with('message', 'Por favor, verifique seu email para continuar.');
            }
            
            // Status inesperado: força redirecionamento para WhatsApp e logga para debugging
            else {
                Log::error('EnsureAccountVerified: Status de verificação inesperado', [
                    'user_id' => $user->id,
                    'user_email' => $user->email,
                    'verification_status' => $user->verification_status,
                    'whatsapp_verified_at' => $user->whatsapp_verified_at,
                    'email_verified_at' => $user->email_verified_at,
                    'is_fully_verified' => $user->isFullyVerified(),
                    'route' => $request->route()?->getName(),
                    'ip' => $request->ip(),
                ]);
                
                return redirect()->route('verification.whatsapp.show')
                    ->with('message', 'Por favor, complete a verificação do seu WhatsApp para continuar.');
            }
        }

        return $next($request);
    }
}