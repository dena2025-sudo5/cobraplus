<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        security_log('SuperAdmin Middleware: Verificando acesso', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'route' => $request->route()?->getName(),
            'user_authenticated' => auth()->check()
        ]);
        
        if (!auth()->check()) {
            \Log::warning('SuperAdmin Middleware: Usuário não autenticado');
            return redirect()->route('login');
        }

        $user = auth()->user();
        
        security_log('SuperAdmin Middleware: Verificando role do usuário', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'user_roles' => $user->roles()->pluck('slug')->toArray()
        ]);
        
        // Verificar se o usuário tem role de Super Admin
        $isSuperAdmin = $user->hasRole('super-admin');
        
        if (!$isSuperAdmin) {
            \Log::error('SuperAdmin Middleware: Acesso negado - usuário não é super admin', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_roles' => $user->roles()->pluck('slug')->toArray()
            ]);
            abort(403, 'Acesso negado. Apenas Super Administradores podem acessar esta área.');
        }
        
        security_log('SuperAdmin Middleware: Acesso autorizado', [
            'user_id' => $user->id,
            'user_email' => $user->email
        ]);

        return $next($request);
    }
}