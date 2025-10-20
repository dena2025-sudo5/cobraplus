<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantAccessMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        security_log('TenantAccess Middleware: Verificando acesso de tenant', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'route' => $request->route()?->getName(),
            'user_authenticated' => auth()->check()
        ]);
        
        if (!auth()->check()) {
            \Log::warning('TenantAccess Middleware: Usuário não autenticado');
            return redirect()->route('login');
        }

        $user = auth()->user();
        
        security_log('TenantAccess Middleware: Verificando role do usuário', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'user_roles' => $user->roles()->pluck('slug')->toArray(),
            'current_team_id' => $user->current_team_id
        ]);
        
        // Verificar se o usuário é Super Admin (tem acesso total)
        $isSuperAdmin = $user->hasRole('super-admin');
        
        if ($isSuperAdmin) {
            security_log('TenantAccess Middleware: Super Admin detectado - acesso total autorizado', [
                'user_id' => $user->id,
                'user_email' => $user->email
            ]);
            return $next($request);
        }
        
        // Verificar se o usuário pertence a um team e tem alguma role válida
        if (!$user->current_team_id) {
            \Log::error('TenantAccess Middleware: Acesso negado - usuário sem team associado', [
                'user_id' => $user->id,
                'user_email' => $user->email
            ]);
            abort(403, 'Acesso negado. Você precisa estar associado a uma equipe.');
        }
        
        // Verificar se o usuário tem alguma role válida no team atual
        $validRoles = ['admin', 'manager', 'seller', 'operator'];
        $hasValidRole = false;
        
        foreach ($validRoles as $role) {
            if ($user->hasRole($role)) {
                $hasValidRole = true;
                break;
            }
        }
        
        if (!$hasValidRole) {
            \Log::error('TenantAccess Middleware: Acesso negado - usuário sem role válida no team', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_roles' => $user->roles()->pluck('slug')->toArray(),
                'team_id' => $user->current_team_id
            ]);
            abort(403, 'Acesso negado. Você não tem permissão para acessar esta área.');
        }
        
        // Determinar se é Admin/Gerente (tem acesso a rotas administrativas)
        $isAdminOrManager = $user->hasRole('admin') || $user->hasRole('manager');
        
        // Obter a rota atual
        $currentRoute = $request->route()?->getName();
        
        // BLOQUEIO GERAL: Vendedores e Operadores NÃO podem acessar NENHUMA rota admin.*
        // (exceto rotas públicas como my-plan se houver)
        $isSellerOrOperator = $user->hasRole('seller') || $user->hasRole('operator');
        $isAdminRoute = $currentRoute && str_starts_with($currentRoute, 'admin.');
        
        if ($isSellerOrOperator && $isAdminRoute) {
            \Log::warning('TenantAccess Middleware: Vendedor/Operador tentando acessar área administrativa', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_role' => $user->roles()->pluck('slug')->first(),
                'blocked_route' => $currentRoute
            ]);
            
            return redirect()->route('dashboard')
                ->with('warning', 'Acesso negado. Você não tem permissão para acessar a área administrativa.');
        }
        
        // Definir rotas restritas APENAS para Super Admin (administração global)
        $superAdminOnlyRoutes = [
            'admin.saas-users',
            'admin.saas-users.show',
            'admin.saas-users.toggle-status',
            'admin.saas-users.delete',
            'admin.plans',
            'admin.plans.create',
            'admin.plans.store',
            'admin.plans.edit',
            'admin.plans.update',
            'admin.plans.destroy',
            'admin.plans.toggle-status',
            'admin.whatsapp.debug',
            'admin.configurations.upload-global' // Upload global de imagens SEO
        ];
        
        // Verificar se é uma requisição para configurações de WhatsApp (apenas super-admin)
        $isConfigurationRoute = $currentRoute === 'admin.configurations';
        $isWhatsAppConfigRequest = $isConfigurationRoute && $request->has('whatsapp');
        
        if ($isWhatsAppConfigRequest && !$isSuperAdmin) {
            \Log::warning('TenantAccess Middleware: Acesso negado - configuração WhatsApp restrita para Super Admin', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_role' => $user->roles()->pluck('slug')->first()
            ]);
            
            return redirect()->route('admin.configurations')
                ->with('warning', 'As configurações de WhatsApp são gerenciadas pelo Super Administrador.');
        }
        
        // Verificar rotas restritas apenas para Super Admin
        if (in_array($currentRoute, $superAdminOnlyRoutes) && !$isSuperAdmin) {
            \Log::warning('TenantAccess Middleware: Acesso negado - rota restrita para Super Admin', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'restricted_route' => $currentRoute,
                'user_role' => $user->roles()->pluck('slug')->first()
            ]);
            
            // Redirecionar para página apropriada baseada na rota
            if (str_contains($currentRoute, 'plans')) {
                return redirect()->route('admin.my-plan')
                    ->with('info', 'Acesso aos planos globais é restrito ao Super Administrador.');
            }
            
            if (str_contains($currentRoute, 'whatsapp')) {
                return redirect()->route('admin.configurations')
                    ->with('info', 'As configurações de WhatsApp são gerenciadas pelo Super Administrador.');
            }
            
            if (str_contains($currentRoute, 'saas-users')) {
                return redirect()->route('admin.users')
                    ->with('info', 'Acesso aos tenants é restrito ao Super Administrador.');
            }
            
            return redirect()->route('dashboard')
                ->with('warning', 'Acesso negado. Esta funcionalidade é restrita ao Super Administrador.');
        }
        
        // ALLOWLIST de rotas permitidas para GERENTE (lista restrita)
        $managerAllowedRoutes = [
            'admin.users',              // Listar usuários
            'admin.users.create',       // Formulário convidar usuário
            'admin.users.store',        // Salvar novo usuário
            'admin.permissions',        // Ver permissões
            'admin.users.role',         // Editar role/permissões
            'admin.configurations',     // Ver configurações (somente leitura)
            'admin.my-plan',            // Ver plano atual (se existir)
        ];
        
        // Verificar se GERENTE está tentando acessar rota admin.* NÃO autorizada
        $isManager = $user->hasRole('manager') && !$user->hasRole('admin');
        if ($isManager && $isAdminRoute && !in_array($currentRoute, $managerAllowedRoutes)) {
            \Log::warning('TenantAccess Middleware: Gerente tentando acessar rota não autorizada', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'blocked_route' => $currentRoute,
                'allowed_routes' => $managerAllowedRoutes
            ]);
            
            return redirect()->route('dashboard')
                ->with('warning', 'Acesso negado. Gerentes têm acesso limitado à área administrativa.');
        }
        
        // ADMIN tem acesso a todas as rotas admin.* (exceto super-admin only)
        
        security_log('TenantAccess Middleware: Acesso autorizado para tenant', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'route' => $currentRoute
        ]);

        return $next($request);
    }
}