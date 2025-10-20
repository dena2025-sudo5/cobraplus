<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Permission;
use App\Models\SystemConfiguration;
use App\Models\SubscriptionPlan;
use App\Models\Team;
use App\Models\TeamSubscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AdminController extends Controller
{
    public function permissions(): InertiaResponse
    {
        $teamId = auth()->user()->current_team_id;
        
        $roles = Role::with(['permissions', 'users' => function($query) use ($teamId) {
            $query->whereHas('teams', function($q) use ($teamId) {
                $q->where('team_id', $teamId);
            });
        }])->get();

        $permissions = Permission::all()->groupBy('module');
        
        $users = User::query()->whereHas('teams', function($query) use ($teamId) {
            $query->where('team_id', $teamId);
        })->with('roles')->get();

        return Inertia::render('Admin/Permissions', [
            'roles' => $roles,
            'permissions' => $permissions,
            'users' => $users,
        ]);
    }

    public function updateUserRole(Request $request, User $user): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'role_id' => 'required|exists:roles,id',
        ]);

        $currentUser = auth()->user();
        $teamId = $currentUser->current_team_id;
        $role = Role::findOrFail($request->role_id);
        $team = Team::findOrFail($teamId);
        
        // SEGURANÇA 1: Apenas Super Administradores podem atribuir a role de super-admin
        if ($role->slug === 'super-admin' && !$currentUser->hasRole('super-admin')) {
            Log::warning('Tentativa não autorizada de atribuir role super-admin via updateUserRole', [
                'user_id' => auth()->id(),
                'target_user_id' => $user->id,
                'role_id' => $role->id,
                'ip' => $request->ip()
            ]);
            
            return back()->with('error', 'Apenas Super Administradores podem atribuir esta role.');
        }
        
        // SEGURANÇA 2: Apenas Admin ou Super Admin podem atribuir Admin ou Manager
        if (in_array($role->slug, ['admin', 'manager'])) {
            if (!$currentUser->hasRole('admin', $team) && !$currentUser->hasRole('super-admin')) {
                Log::warning('Tentativa não autorizada de atribuir role privilegiada via updateUserRole', [
                    'user_id' => auth()->id(),
                    'current_role' => $currentUser->roles()->where('user_role.team_id', $teamId)->first()?->slug,
                    'attempted_role' => $role->slug,
                    'target_user_id' => $user->id,
                    'ip' => $request->ip()
                ]);
                
                return back()->with('error', 'Apenas Administradores podem atribuir role de Administrador ou Gerente.');
            }
        }
        
        // SEGURANÇA 3: Vendedores e Operadores NÃO podem atribuir roles
        $currentUserRole = $currentUser->roles()->where('user_role.team_id', $teamId)->first();
        if ($currentUserRole && in_array($currentUserRole->slug, ['seller', 'operator'])) {
            Log::warning('Tentativa não autorizada de vendedor/operador atribuir role via updateUserRole', [
                'user_id' => auth()->id(),
                'current_role' => $currentUserRole->slug,
                'attempted_role' => $role->slug,
                'target_user_id' => $user->id,
                'ip' => $request->ip()
            ]);
            
            return back()->with('error', 'Você não tem permissão para alterar roles de usuários.');
        }
        
        // SEGURANÇA 4: Impedir que super-admin remova sua própria role
        if (auth()->id() === $user->id && 
            $currentUserRole && 
            $currentUserRole->slug === 'super-admin' && 
            $role->slug !== 'super-admin') {
            
            Log::warning('Tentativa de super-admin remover própria role via updateUserRole', [
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return back()->with('error', 'Super Administradores não podem remover sua própria role de super-admin.');
        }
        
        // Obter role anterior para auditoria
        $previousRole = $user->roles()
            ->where('user_role.team_id', $teamId)
            ->first();
        
        // Remover roles existentes da equipe atual
        $user->roles()->wherePivot('team_id', $teamId)->detach();
        
        // Adicionar novo role usando o método seguro
        $user->assignRole($role, $team);
        
        // AUDITORIA: Log quando super-admin é atribuído ou removido
        if ($role->slug === 'super-admin' || ($previousRole && $previousRole->slug === 'super-admin')) {
            Log::info('Alteração de role super-admin via updateUserRole', [
                'admin_user_id' => auth()->id(),
                'admin_user_name' => auth()->user()->name,
                'target_user_id' => $user->id,
                'target_user_name' => $user->name,
                'previous_role' => $previousRole ? $previousRole->slug : null,
                'new_role' => $role->slug,
                'team_id' => $teamId,
                'ip' => $request->ip(),
                'timestamp' => now()
            ]);
        }

        return back()->with('success', 'Permissões do usuário atualizadas com sucesso!');
    }

    public function configurations(): InertiaResponse
    {
        $teamId = auth()->user()->current_team_id;
        
        // Buscar configurações por tenant (exceto WhatsApp)
        $tenantConfigurations = SystemConfiguration::query()
            ->where('team_id', $teamId)
            ->whereNotIn('group', ['whatsapp'])
            ->get()
            ->groupBy('group');
            
        // Buscar configurações globais do WhatsApp, Google e SEO (team_id = 1 ou null para global)
        $globalConfigurations = SystemConfiguration::query()
            ->whereIn('group', ['whatsapp', 'google', 'seo'])
            ->where(function($query) {
                $query->where('team_id', 1) // Super admin team
                      ->orWhereNull('team_id'); // Configurações globais
            })
            ->get()
            ->groupBy('group');
            
        // Combinar configurações
        $configurations = $tenantConfigurations;
        if ($globalConfigurations->has('whatsapp')) {
            $configurations['whatsapp'] = $globalConfigurations['whatsapp'];
        }
        if ($globalConfigurations->has('google')) {
            $configurations['google'] = $globalConfigurations['google'];
        }
        if ($globalConfigurations->has('seo')) {
            $configurations['seo'] = $globalConfigurations['seo'];
        }

        // Configurações padrão se não existirem
        $defaultConfigs = $this->getDefaultConfigurations();
        
        foreach ($defaultConfigs as $group => $configs) {
            if (!isset($configurations[$group])) {
                $configurations[$group] = collect();
            }
            
            foreach ($configs as $key => $config) {
                $exists = $configurations[$group]->firstWhere('key', $key);
                if (!$exists) {
                    $configurations[$group]->push((object) [
                        'key' => $key,
                        'value' => $config['default'],
                        'type' => $config['type'],
                        'description' => $config['description'],
                        'group' => $group,
                    ]);
                }
            }
        }

        return Inertia::render('Admin/Configurations', [
            'configurations' => $configurations,
            'userType' => auth()->user()->hasRole('super-admin') ? 'super_admin' : 'tenant',
        ]);
    }

    public function updateConfigurations(Request $request): \Illuminate\Http\RedirectResponse
    {
        $teamId = auth()->user()->current_team_id;
        $isSuperAdmin = auth()->user()->hasRole('super-admin');
        
        \Log::info('Dados recebidos para salvar configurações:', $request->all());
        
        foreach ($request->all() as $key => $value) {
            if (str_starts_with($key, 'config_')) {
                $configKey = str_replace('config_', '', $key);
                
                $logValue = is_string($value) || is_numeric($value) || is_bool($value) 
                    ? $value 
                    : (is_object($value) ? get_class($value) : gettype($value));
                \Log::info("Processando configuração: {$configKey} = {$logValue}");
                
                // Determinar tipo baseado no valor
                $type = 'string';
                if (is_bool($value)) {
                    $type = 'boolean';
                } elseif (is_numeric($value)) {
                    $type = 'integer';
                } elseif (is_array($value)) {
                    $type = 'json';
                }
                
                try {
                    // Configurações do WhatsApp, Google e SEO são globais (apenas super admin pode alterar)
                    if (str_starts_with($configKey, 'whatsapp_') || 
                        str_starts_with($configKey, 'google_recaptcha_') || 
                        str_starts_with($configKey, 'seo_')) {
                        if ($isSuperAdmin) {
                            // Salvar como configuração global (team_id = 1)
                            SystemConfiguration::set($configKey, $value, $type, 1);
                            \Log::info("Configuração global {$configKey} salva com sucesso");
                        } else {
                            \Log::warning("Tenant tentou alterar configuração global: {$configKey}");
                        }
                    } else {
                        // Outras configurações são por tenant
                        SystemConfiguration::set($configKey, $value, $type, $teamId);
                        \Log::info("Configuração {$configKey} salva com sucesso para team {$teamId}");
                    }
                } catch (\Exception $e) {
                    \Log::error("Erro ao salvar configuração {$configKey}: " . $e->getMessage());
                }
            }
        }

        return back()->with('success', 'Configurações atualizadas com sucesso!');
    }

    /**
     * Testa a conexão SMTP
     */
    public function testEmailConnection(Request $request)
    {
        \Log::info('AdminController::testEmailConnection - Iniciando teste de conexão SMTP', [
            'user_id' => auth()->id(),
            'team_id' => auth()->user()->current_team_id
        ]);
        
        try {
            $teamId = auth()->user()->current_team_id;
            \Log::info('AdminController::testEmailConnection - Criando EmailService', ['team_id' => $teamId]);
            
            $emailService = new \App\Services\EmailService($teamId);
            
            \Log::info('AdminController::testEmailConnection - Chamando testConnection()');
            $result = $emailService->testConnection();
            
            \Log::info('AdminController::testEmailConnection - Resultado do teste', $result);
            return response()->json($result);
            
        } catch (\Exception $e) {
            \Log::error('AdminController::testEmailConnection - Erro capturado', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao testar conexão: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Envia email de teste
     */
    public function sendTestEmail(Request $request)
    {
        \Log::info('AdminController::sendTestEmail - Iniciando envio de email de teste', [
            'user_id' => auth()->id(),
            'team_id' => auth()->user()->current_team_id,
            'test_email' => $request->test_email
        ]);
        
        try {
            \Log::info('AdminController::sendTestEmail - Validando dados do request');
            $request->validate([
                'test_email' => 'required|email'
            ]);
            
            $teamId = auth()->user()->current_team_id;
            \Log::info('AdminController::sendTestEmail - Criando EmailService', ['team_id' => $teamId]);
            
            $emailService = new \App\Services\EmailService($teamId);
            
            \Log::info('AdminController::sendTestEmail - Chamando sendTestEmail()', [
                'email_destino' => $request->test_email
            ]);
            
            $result = $emailService->sendTestEmail($request->test_email);
            
            \Log::info('AdminController::sendTestEmail - Resultado do envio', $result);
            return response()->json($result);
            
        } catch (\Exception $e) {
            \Log::error('AdminController::sendTestEmail - Erro capturado', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao enviar email de teste: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Upload de imagens globais para SEO (apenas Super Admin)
     */
    public function uploadGlobalImage(Request $request): JsonResponse
    {
        try {
            // Verificar se é super admin
            $isSuperAdmin = auth()->user()->hasRole('super-admin');
            
            if (!$isSuperAdmin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Apenas super administradores podem fazer upload de imagens globais'
                ], 403);
            }
            
            // Validar request
            $request->validate([
                'file' => 'required|file|mimes:png,jpg,jpeg,webp,ico|max:2048', // 2MB max
                'type' => 'required|in:favicon,logo,og,twitter'
            ]);
            
            $file = $request->file('file');
            $type = $request->input('type');
            
            // Criar diretório se não existir
            $directory = storage_path('app/public/branding/global');
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }
            
            // Gerar nome único para o arquivo (usar guessExtension para segurança)
            $extension = $file->guessExtension() ?? $file->getClientOriginalExtension();
            $filename = $type . '_' . time() . '_' . uniqid() . '.' . $extension;
            
            // Salvar arquivo
            $path = $file->storeAs('branding/global', $filename, 'public');
            
            // Gerar URL pública
            $url = asset('storage/' . $path);
            
            // Determinar qual configuração atualizar
            $configKey = match($type) {
                'favicon' => 'seo_favicon_path',
                'logo' => 'seo_logo_path',
                'og' => 'seo_og_image',
                'twitter' => 'seo_twitter_image',
            };
            
            // Salvar no SystemConfiguration (team_id = 1 para global)
            SystemConfiguration::set($configKey, $path, 'string', 1);
            
            \Log::info('Upload global de imagem SEO realizado', [
                'type' => $type,
                'filename' => $filename,
                'path' => $path,
                'user_id' => auth()->id()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Imagem enviada com sucesso',
                'path' => $path,
                'url' => $url,
                'type' => $type
            ]);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Arquivo inválido: ' . implode(', ', $e->validator->errors()->all())
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Erro ao fazer upload de imagem global SEO', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao fazer upload: ' . $e->getMessage()
            ], 500);
        }
    }

    public function plans(): InertiaResponse
    {
        $plans = SubscriptionPlan::query()->orderBy('created_at', 'desc')->get();
        
        $currentSubscription = TeamSubscription::query()
            ->where('team_id', auth()->user()->current_team_id)
            ->whereIn('status', ['active', 'trial'])
            ->with('plan')
            ->first();

        return Inertia::render('Admin/PlansManagement', [
            'plans' => $plans,
            'currentSubscription' => $currentSubscription,
        ]);
    }

    public function createPlan(): InertiaResponse
    {
        return Inertia::render('Admin/CreatePlan');
    }

    public function storePlan(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'billing_period' => 'required|in:monthly,yearly',
            'features' => 'required|array|min:1',
            'max_users' => 'nullable|integer|min:1',
            'max_customers' => 'nullable|integer|min:1',
            'max_products' => 'nullable|integer|min:1',
            'max_sales_monthly' => 'nullable|integer|min:1',
            'has_whatsapp' => 'boolean',
            'has_reports' => 'boolean',
            'has_api_access' => 'boolean',
            'status' => 'required|in:active,inactive',
        ]);

        SubscriptionPlan::create($request->all());

        return redirect()->route('admin.plans')
            ->with('success', 'Plano criado com sucesso!');
    }

    public function editPlan(SubscriptionPlan $plan): InertiaResponse
    {
        return Inertia::render('Admin/EditPlan', [
            'plan' => $plan,
        ]);
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'billing_period' => 'required|in:monthly,yearly',
            'features' => 'required|array|min:1',
            'max_users' => 'nullable|integer|min:1',
            'max_customers' => 'nullable|integer|min:1',
            'max_products' => 'nullable|integer|min:1',
            'max_sales_monthly' => 'nullable|integer|min:1',
            'has_whatsapp' => 'boolean',
            'has_reports' => 'boolean',
            'has_api_access' => 'boolean',
            'status' => 'required|in:active,inactive',
        ]);

        $plan->update($request->all());

        return redirect()->route('admin.plans')
            ->with('success', 'Plano atualizado com sucesso!');
    }

    public function destroyPlan(SubscriptionPlan $plan): \Illuminate\Http\RedirectResponse
    {
        // Verificar se existem assinaturas ativas para este plano
        $activeSubscriptions = TeamSubscription::where('plan_id', $plan->id)
            ->whereIn('status', ['active', 'trial'])
            ->count();

        if ($activeSubscriptions > 0) {
            return redirect()->route('admin.plans')
                ->with('error', 'Não é possível excluir um plano que possui assinaturas ativas.');
        }

        $plan->delete();

        return redirect()->route('admin.plans')
            ->with('success', 'Plano excluído com sucesso!');
    }

    public function togglePlanStatus(SubscriptionPlan $plan): \Illuminate\Http\RedirectResponse
    {
        $plan->update([
            'status' => $plan->status === 'active' ? 'inactive' : 'active'
        ]);

        $status = $plan->status === 'active' ? 'ativado' : 'desativado';
        
        return redirect()->route('admin.plans')
            ->with('success', "Plano {$status} com sucesso!");
    }

    public function users(): InertiaResponse
    {
        $teamId = auth()->user()->current_team_id;
        
        $users = User::query()->whereHas('teams', function($query) use ($teamId) {
            $query->where('team_id', $teamId);
        })
        ->with(['roles', 'teams' => function($query) use ($teamId) {
            $query->where('team_id', $teamId);
        }])
        ->select([
            'id', 
            'name', 
            'email', 
            'current_team_id',
            'email_verified_at',
            'whatsapp_verified_at',
            'verification_status',
            'created_at',
            'updated_at'
        ])
        ->get();

        $roles = Role::all();
        
        // Verificar se o usuário atual é super admin
        $isSuperAdmin = auth()->user()->hasRole('super-admin');

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'roles' => $roles,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    public function createUser(): InertiaResponse
    {
        $currentUser = auth()->user();
        $teamId = $currentUser->current_team_id;
        $team = Team::findOrFail($teamId);
        
        // SEGURANÇA 1: Vendedores e Operadores NÃO podem acessar esta área
        $currentUserRole = $currentUser->roles()->where('user_role.team_id', $teamId)->first();
        if ($currentUserRole && in_array($currentUserRole->slug, ['seller', 'operator'])) {
            Log::warning('Tentativa não autorizada de vendedor/operador acessar criação de usuário', [
                'user_id' => auth()->id(),
                'current_role' => $currentUserRole->slug,
                'ip' => request()->ip()
            ]);
            
            abort(403, 'Você não tem permissão para criar usuários.');
        }
        
        // SEGURANÇA 2: Filtrar roles baseado no usuário atual
        $isSuperAdmin = $currentUser->hasRole('super-admin');
        $isAdmin = $currentUser->hasRole('admin', $team);
        
        if ($isSuperAdmin) {
            // Super Admin vê todas as roles
            $roles = Role::all();
        } elseif ($isAdmin) {
            // Admin vê todas exceto super-admin
            $roles = Role::where('slug', '!=', 'super-admin')->get();
        } else {
            // Manager só pode criar Seller e Operator
            $roles = Role::whereIn('slug', ['seller', 'operator'])->get();
        }
        
        return Inertia::render('Admin/CreateUser', [
            'roles' => $roles,
        ]);
    }



    public function storeUser(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role_id' => 'required|exists:roles,id',
            'status' => 'required|in:active,inactive',
        ]);

        $teamId = auth()->user()->current_team_id;
        $team = Team::findOrFail($teamId);
        $role = Role::findOrFail($request->role_id);
        $currentUser = auth()->user();
        
        // SEGURANÇA 1: Apenas Super Administradores podem criar usuários com role de super-admin
        if ($role->slug === 'super-admin' && !$currentUser->hasRole('super-admin')) {
            Log::warning('Tentativa não autorizada de criar usuário com role super-admin', [
                'user_id' => auth()->id(),
                'role_id' => $role->id,
                'ip' => $request->ip()
            ]);
            
            return back()->with('error', 'Apenas Super Administradores podem criar usuários com esta role.');
        }
        
        // SEGURANÇA 2: Apenas Admin ou Super Admin podem criar Admin ou Manager
        if (in_array($role->slug, ['admin', 'manager'])) {
            if (!$currentUser->hasRole('admin', $team) && !$currentUser->hasRole('super-admin')) {
                Log::warning('Tentativa não autorizada de criar usuário com role privilegiada', [
                    'user_id' => auth()->id(),
                    'current_role' => $currentUser->roles()->where('user_role.team_id', $teamId)->first()?->slug,
                    'attempted_role' => $role->slug,
                    'ip' => $request->ip()
                ]);
                
                return back()->with('error', 'Apenas Administradores podem criar usuários com role de Administrador ou Gerente.');
            }
        }
        
        // SEGURANÇA 3: Vendedores e Operadores NÃO podem criar usuários
        $currentUserRole = $currentUser->roles()->where('user_role.team_id', $teamId)->first();
        if ($currentUserRole && in_array($currentUserRole->slug, ['seller', 'operator'])) {
            Log::warning('Tentativa não autorizada de vendedor/operador criar usuário', [
                'user_id' => auth()->id(),
                'current_role' => $currentUserRole->slug,
                'ip' => $request->ip()
            ]);
            
            return back()->with('error', 'Você não tem permissão para criar usuários.');
        }
        
        // VALIDAÇÃO 4: Verificar limite de usuários do plano
        if (!$currentUser->hasRole('super-admin')) {
            $planContext = app(\App\Services\PlanContext::class);
            
            if (!$planContext->canPerformAction($team, 'users')) {
                $currentPlan = $planContext->getCurrentPlan($team);
                $currentUserCount = $team->users()->count();
                
                Log::warning('Tentativa de criar usuário além do limite do plano', [
                    'user_id' => auth()->id(),
                    'team_id' => $teamId,
                    'plan' => $currentPlan?->name,
                    'max_users' => $currentPlan?->max_users,
                    'current_users' => $currentUserCount,
                    'ip' => $request->ip()
                ]);
                
                return back()->with('error', 
                    "Limite de usuários atingido. Seu plano permite no máximo {$currentPlan?->max_users} usuários. " .
                    "Atualmente você tem {$currentUserCount} usuários. Faça upgrade do seu plano para adicionar mais usuários."
                );
            }
        }
        
        // Criar usuário
        $user = User::query()->create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'current_team_id' => $teamId,
        ]);

        // Atribuir role e adicionar à equipe
        // Adicionar à equipe atual com role_id
        $user->teams()->attach($teamId, ['role_id' => $role->id]);
        
        // Também usar assignRole para garantir consistência
        $user->assignRole($role, $team);
        
        // Definir status inicial (email_verified_at para simular ativo/inativo)
        if ($request->status === 'active') {
            $user->update(['email_verified_at' => now()]);
        }
        
        // AUDITORIA: Log quando super-admin é criado
        if ($role->slug === 'super-admin') {
            Log::info('Novo usuário criado com role super-admin', [
                'admin_user_id' => auth()->id(),
                'admin_user_name' => auth()->user()->name,
                'new_user_id' => $user->id,
                'new_user_email' => $user->email,
                'team_id' => $teamId,
                'ip' => $request->ip(),
                'timestamp' => now()
            ]);
        }

        return redirect('/admin/users')->with('success', 'Usuário criado com sucesso!');
    }

    public function editUser(User $user): InertiaResponse
    {
        $currentUser = auth()->user();
        $teamId = $currentUser->current_team_id;
        $team = Team::findOrFail($teamId);
        
        // Verificar se o usuário pertence à equipe atual
        if (!$user->teams()->where('team_id', $teamId)->exists()) {
            abort(404);
        }
        
        // SEGURANÇA 1: Vendedores e Operadores NÃO podem acessar esta área
        $currentUserRole = $currentUser->roles()->where('user_role.team_id', $teamId)->first();
        if ($currentUserRole && in_array($currentUserRole->slug, ['seller', 'operator'])) {
            Log::warning('Tentativa não autorizada de vendedor/operador acessar edição de usuário', [
                'user_id' => auth()->id(),
                'current_role' => $currentUserRole->slug,
                'target_user_id' => $user->id,
                'ip' => request()->ip()
            ]);
            
            abort(403, 'Você não tem permissão para editar usuários.');
        }

        // SEGURANÇA 2: Filtrar roles baseado no usuário atual
        $isSuperAdmin = $currentUser->hasRole('super-admin');
        $isAdmin = $currentUser->hasRole('admin', $team);
        
        if ($isSuperAdmin) {
            // Super Admin vê todas as roles
            $roles = Role::all();
        } elseif ($isAdmin) {
            // Admin vê todas exceto super-admin
            $roles = Role::where('slug', '!=', 'super-admin')->get();
        } else {
            // Manager só pode gerenciar Seller e Operator
            $roles = Role::whereIn('slug', ['seller', 'operator'])->get();
        }
        
        $user->load('roles');
        
        return Inertia::render('Admin/EditUser', [
            'user' => $user,
            'roles' => $roles,
        ]);
    }

    public function updateUser(Request $request, User $user): \Illuminate\Http\RedirectResponse
    {
        $currentUser = auth()->user();
        $teamId = $currentUser->current_team_id;
        $team = Team::findOrFail($teamId);
        
        // Verificar se o usuário pertence à equipe atual
        if (!$user->teams()->where('team_id', $teamId)->exists()) {
            abort(404);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role_id' => 'required|exists:roles,id',
            'status' => 'required|in:active,inactive',
        ]);
        
        $role = Role::findOrFail($request->role_id);
        
        // SEGURANÇA 1: Apenas Super Administradores podem atribuir role de super-admin
        if ($role->slug === 'super-admin' && !$currentUser->hasRole('super-admin')) {
            Log::warning('Tentativa não autorizada de atualizar usuário com role super-admin', [
                'user_id' => auth()->id(),
                'target_user_id' => $user->id,
                'role_id' => $role->id,
                'ip' => $request->ip()
            ]);
            
            return back()->with('error', 'Apenas Super Administradores podem atribuir esta role.');
        }
        
        // SEGURANÇA 2: Apenas Admin ou Super Admin podem atribuir Admin ou Manager
        if (in_array($role->slug, ['admin', 'manager'])) {
            if (!$currentUser->hasRole('admin', $team) && !$currentUser->hasRole('super-admin')) {
                Log::warning('Tentativa não autorizada de atribuir role privilegiada', [
                    'user_id' => auth()->id(),
                    'current_role' => $currentUser->roles()->where('user_role.team_id', $teamId)->first()?->slug,
                    'attempted_role' => $role->slug,
                    'target_user_id' => $user->id,
                    'ip' => $request->ip()
                ]);
                
                return back()->with('error', 'Apenas Administradores podem atribuir role de Administrador ou Gerente.');
            }
        }
        
        // SEGURANÇA 3: Vendedores e Operadores NÃO podem atualizar usuários
        $currentUserRole = $currentUser->roles()->where('user_role.team_id', $teamId)->first();
        if ($currentUserRole && in_array($currentUserRole->slug, ['seller', 'operator'])) {
            Log::warning('Tentativa não autorizada de vendedor/operador atualizar usuário', [
                'user_id' => auth()->id(),
                'current_role' => $currentUserRole->slug,
                'target_user_id' => $user->id,
                'ip' => $request->ip()
            ]);
            
            return back()->with('error', 'Você não tem permissão para atualizar usuários.');
        }
        
        // SEGURANÇA 4: Impedir que super-admin remova sua própria role
        if (auth()->id() === $user->id && 
            $currentUserRole && 
            $currentUserRole->slug === 'super-admin' && 
            $role->slug !== 'super-admin') {
            
            Log::warning('Tentativa de super-admin remover própria role via updateUser', [
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return back()->with('error', 'Super Administradores não podem remover sua própria role de super-admin.');
        }
        
        // Obter role anterior para auditoria
        $previousRole = $user->roles()
            ->where('user_role.team_id', $teamId)
            ->first();

        // Atualizar dados básicos
        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        // Atualizar senha se fornecida
        if ($request->password) {
            $user->update(['password' => bcrypt($request->password)]);
        }

        // Atualizar role para a equipe atual
        $user->roles()->wherePivot('team_id', $teamId)->detach();
        $user->roles()->attach($request->role_id, ['team_id' => $teamId]);
        
        // AUDITORIA: Log quando super-admin é atribuído ou removido
        if ($role->slug === 'super-admin' || ($previousRole && $previousRole->slug === 'super-admin')) {
            Log::info('Alteração de role super-admin via updateUser', [
                'admin_user_id' => auth()->id(),
                'admin_user_name' => auth()->user()->name,
                'target_user_id' => $user->id,
                'target_user_name' => $user->name,
                'previous_role' => $previousRole ? $previousRole->slug : null,
                'new_role' => $role->slug,
                'team_id' => $teamId,
                'ip' => $request->ip(),
                'timestamp' => now()
            ]);
        }

        return back()->with('success', 'Usuário atualizado com sucesso!');
    }

    public function toggleUserStatus(User $user)
    {
        $teamId = auth()->user()->current_team_id;
        
        // Verificar se o usuário pertence à equipe atual
        if (!$user->teams()->where('team_id', $teamId)->exists()) {
            return new JsonResponse(['success' => false, 'message' => 'Usuário não encontrado']);
        }

        // Não permitir desativar o próprio usuário
        if ($user->id === auth()->id()) {
            return new JsonResponse(['success' => false, 'message' => 'Você não pode desativar sua própria conta']);
        }

        // Toggle status (simulado através de email_verified_at)
        $newStatus = $user->email_verified_at ? null : now();
        $user->update(['email_verified_at' => $newStatus]);

        $statusText = $newStatus ? 'ativado' : 'desativado';
        
        return new JsonResponse([
            'success' => true, 
            'message' => "Usuário {$statusText} com sucesso!",
            'status' => $newStatus ? 'active' : 'inactive'
        ]);
    }

    public function verifyUser(User $user): \Illuminate\Http\RedirectResponse
    {
        $admin = auth()->user();
        $teamId = $admin->current_team_id;
        $isSuperAdmin = $admin->hasRole('super-admin');

        // Verificar se admin tem permissão (admin ou super-admin)
        if (!$admin->hasRole('admin') && !$isSuperAdmin) {
            Log::warning('AdminController::verifyUser - Tentativa de verificação sem permissão', [
                'admin_id' => $admin->id,
                'admin_email' => $admin->email,
                'user_id' => $user->id,
                'ip' => request()->ip(),
            ]);
            throw ValidationException::withMessages([
                'message' => 'Você não tem permissão para verificar usuários'
            ]);
        }

        // Verificar se user existe
        if (!$user) {
            throw ValidationException::withMessages([
                'message' => 'Usuário não encontrado'
            ]);
        }

        // Verificar se user pertence ao mesmo team (exceto super-admin)
        if (!$isSuperAdmin && !$user->teams()->where('team_id', $teamId)->exists()) {
            Log::warning('AdminController::verifyUser - Tentativa de verificar usuário de outra equipe', [
                'admin_id' => $admin->id,
                'admin_email' => $admin->email,
                'admin_team_id' => $teamId,
                'user_id' => $user->id,
                'user_email' => $user->email,
                'ip' => request()->ip(),
            ]);
            throw ValidationException::withMessages([
                'message' => 'Usuário não encontrado nesta equipe'
            ]);
        }

        // Impedir que usuário verifique a si mesmo
        if ($user->id === $admin->id) {
            Log::warning('AdminController::verifyUser - Tentativa de auto-verificação', [
                'admin_id' => $admin->id,
                'admin_email' => $admin->email,
                'ip' => request()->ip(),
            ]);
            throw ValidationException::withMessages([
                'message' => 'Você não pode verificar sua própria conta'
            ]);
        }

        // Armazenar status anterior para log
        $previousStatus = $user->verification_status;
        $previousEmailVerified = $user->email_verified_at;
        $previousWhatsAppVerified = $user->whatsapp_verified_at;

        // Marcar email_verified_at se null
        if (is_null($user->email_verified_at)) {
            $user->email_verified_at = now();
        }

        // Marcar whatsapp_verified_at se null
        if (is_null($user->whatsapp_verified_at)) {
            $user->whatsapp_verified_at = now();
        }

        // Definir verification_status como 'verified'
        $user->verification_status = 'verified';

        // Salvar alterações
        $user->save();

        // Registrar log de auditoria detalhado
        Log::info('AdminController::verifyUser - Usuário verificado manualmente', [
            'admin_id' => $admin->id,
            'admin_email' => $admin->email,
            'admin_role' => $isSuperAdmin ? 'super-admin' : 'admin',
            'user_id' => $user->id,
            'user_email' => $user->email,
            'user_name' => $user->name,
            'verification_type' => 'manual',
            'previous_status' => $previousStatus,
            'new_status' => 'verified',
            'previous_email_verified' => $previousEmailVerified ? $previousEmailVerified->format('Y-m-d H:i:s') : null,
            'new_email_verified' => $user->email_verified_at->format('Y-m-d H:i:s'),
            'previous_whatsapp_verified' => $previousWhatsAppVerified ? $previousWhatsAppVerified->format('Y-m-d H:i:s') : null,
            'new_whatsapp_verified' => $user->whatsapp_verified_at->format('Y-m-d H:i:s'),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now()->format('Y-m-d H:i:s'),
        ]);

        // Redirecionar de volta com mensagem de sucesso (Inertia tratará o flash)
        return redirect()->back()->with('success', 'Usuário verificado com sucesso');
    }

    public function whatsapp(): InertiaResponse
    {
        try {
            // 🚀 NOVA ARQUITETURA 10/10 - Usando WhatsAppManager refatorado
            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => false,
                    'connectionStatus' => 'error',
                    'error' => 'Equipe não encontrada'
                ]);
            }
            
            // Usa nova arquitetura com injeção de dependência
            $configManager = app(\App\Services\Refactored\ConfigurationManager::class);
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            // Verifica configuração da Evolution API
            $hasGlobalConfig = $configManager->isEvolutionApiConfigured(1);
            
            if (!$hasGlobalConfig) {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => false,
                    'connectionStatus' => 'not_configured',
                    'instanceName' => $whatsAppManager->getInstanceName(),
                    'error' => 'Evolution API não configurada. Configure em Configurações > WhatsApp.'
                ]);
            }
            
            // Obtém status da conexão usando nova arquitetura
            $status = $whatsAppManager->getConnectionStatus();
            
            Log::info('🚀 AdminController::whatsapp - Nova arquitetura 10/10', [
                'team_id' => $team->id,
                'instance_name' => $whatsAppManager->getInstanceName(),
                'status' => $status['state'] ?? $status['status'] ?? 'unknown',
                'connected' => $status['connected'] ?? false,
                'architecture_version' => '10/10'
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => $status['state'] ?? $status['status'] ?? 'unknown',
                'connected' => $status['connected'] ?? false,
                'message' => $status['message'] ?? 'Status não disponível',
                'accountInfo' => $status['instance_info'] ?? null,
                'instanceName' => $whatsAppManager->getInstanceName(),
                'architectureVersion' => '10/10' // Indica que está usando nova arquitetura
            ]);
            
        } catch (\Exception $e) {
            Log::error('AdminController::whatsapp - Erro na nova arquitetura', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => false,
                'connectionStatus' => 'error',
                'error' => 'Erro na nova arquitetura: ' . $e->getMessage()
            ]);
        }
    }



    /**
     * Teste de conexão WhatsApp - Retorna JSON para AJAX ou página Inertia
     */
    public function testWhatsAppConnection(Request $request)
    {
        Log::info('🚀 AdminController::testWhatsAppConnection - Nova Arquitetura 10/10', [
            'user_id' => auth()->id(),
            'team_id' => auth()->user()->current_team_id,
            'architecture_version' => '10/10',
            'is_ajax' => $request->ajax() || $request->wantsJson()
        ]);

        try {
            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                if (($request->ajax() || $request->wantsJson() || $request->header('Content-Type') === 'application/json') 
                    && $request->has('api_url')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Equipe não encontrada'
                    ], 400);
                }
                
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => false,
                    'connectionStatus' => 'error'
                ])->with('error', 'Equipe não encontrada');
            }
            
            // 🚀 Nova arquitetura com injeção de dependência
            $configManager = app(\App\Services\Refactored\ConfigurationManager::class);
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            // Para requisições AJAX (da página de configurações), usar dados do request
            if (($request->ajax() || $request->wantsJson() || $request->header('Content-Type') === 'application/json') 
                && $request->has('api_url') && $request->has('api_key')) {
                
                $apiUrl = $request->input('api_url');
                $apiKey = $request->input('api_key');
                
                if (!$apiUrl || !$apiKey) {
                    return response()->json([
                        'success' => false,
                        'message' => 'URL da API e chave são obrigatórias'
                    ], 400);
                }
                
                // Testa conectividade com dados fornecidos
                $apiClient = app(\App\Services\Refactored\EvolutionApiClient::class);
                $testResult = $apiClient->testConnectionWithCredentials($apiUrl, $apiKey);
                
                Log::info('🚀 AdminController::testWhatsAppConnection - Teste AJAX concluído', [
                    'success' => $testResult['success'],
                    'message' => $testResult['message']
                ]);
                
                return response()->json($testResult);
            }
            
            // Para requisições normais, usar configuração salva
            $isConfigured = $configManager->isEvolutionApiConfigured(1);
            Log::info('🚀 AdminController::testWhatsAppConnection - Verificando configuração', [
                'team_id' => $team->id,
                'is_configured' => $isConfigured
            ]);
            
            if (!$isConfigured) {
                Log::info('🚀 AdminController::testWhatsAppConnection - Evolution API não configurada');
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => false,
                    'connectionStatus' => 'error',
                    'instanceName' => $whatsAppManager->getInstanceName()
                ])->with('error', 'Evolution API não configurada. Configure em Configurações > WhatsApp.');
            }

            // Testa conectividade usando nova arquitetura
            Log::info('🚀 AdminController::testWhatsAppConnection - Testando conectividade da API');
            $apiClient = app(\App\Services\Refactored\Contracts\ApiClientInterface::class);
            
            // Configura o client para o team atual
            if (method_exists($apiClient, 'configureForTeam')) {
                $apiClient->configureForTeam(1);
            }
            
            $connectionTest = $apiClient->testConnection();
            
            Log::info('🚀 AdminController::testWhatsAppConnection - Resultado do teste de conectividade', [
                'connection_successful' => $connectionTest
            ]);
            
            if (!$connectionTest) {
                Log::warning('🚀 AdminController::testWhatsAppConnection - Falha na conectividade da API');
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => true,
                    'connectionStatus' => 'error',
                    'instanceName' => $whatsAppManager->getInstanceName()
                ])->with('error', 'Não foi possível conectar com a API Evolution. Verifique as configurações.');
            }

            // Obtém status usando WhatsAppManager refatorado
            Log::info('🚀 AdminController::testWhatsAppConnection - Obtendo status da conexão');
            $status = $whatsAppManager->getConnectionStatus();
            
            Log::info('🚀 AdminController::testWhatsAppConnection - Status obtido com nova arquitetura', [
                'status' => $status['state'] ?? $status['status'] ?? 'unknown',
                'connected' => $status['connected'] ?? false,
                'instance_name' => $whatsAppManager->getInstanceName()
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => $status['state'] ?? $status['status'] ?? 'unknown',
                'connected' => $status['connected'] ?? false,
                'message' => $status['message'] ?? 'Status não disponível',
                'accountInfo' => $status['instance_info'] ?? null,
                'instanceName' => $whatsAppManager->getInstanceName(),
                'architectureVersion' => '10/10'
            ])->with('success', 'Conexão testada com sucesso usando nova arquitetura!');

        } catch (\Exception $e) {
            Log::error('AdminController::testWhatsAppConnection - Erro na nova arquitetura', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            if (($request->ajax() || $request->wantsJson() || $request->header('Content-Type') === 'application/json') 
                && $request->has('api_url')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro no teste de conexão: ' . $e->getMessage()
                ], 500);
            }

            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error'
            ])->with('error', 'Erro no teste de conexão: ' . $e->getMessage());
        }
    }



    public function generateQRCode()
    {
        try {
            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => false,
                    'connectionStatus' => 'error'
                ])->with('error', 'Equipe não encontrada');
            }
            
            // 🚀 Nova arquitetura 10/10
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            Log::info('🚀 AdminController::generateQRCode - Nova Arquitetura 10/10', [
                'team_id' => $team->id,
                'instance_name' => $whatsAppManager->getInstanceName()
            ]);
            
            // Usa WhatsAppManager refatorado
            $qrResult = $whatsAppManager->getQrCode();
            
            Log::info('🚀 AdminController::generateQRCode - Resultado nova arquitetura', [
                'success' => $qrResult['success'] ?? false,
                'has_qr_code' => isset($qrResult['qr_code']),
                'qr_code_length' => isset($qrResult['qr_code']) ? strlen($qrResult['qr_code']) : 0,
                'message' => $qrResult['message'] ?? 'sem mensagem'
            ]);
            
            if ($qrResult['success'] && isset($qrResult['qr_code'])) {
                // Formatar QR Code para exibição no browser
                $qrCodeFormatted = $this->formatQRCodeForDisplay($qrResult['qr_code']);
                
                return Inertia::render('Admin/WhatsApp', [
                    'qrCode' => $qrCodeFormatted,
                    'hasGlobalConfig' => true,
                    'connectionStatus' => 'needs_qr',
                    'instanceName' => $whatsAppManager->getInstanceName(),
                    'architectureVersion' => '10/10'
                ])->with('success', 'QR Code gerado com nova arquitetura! Escaneie com seu WhatsApp.');
            }

            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error',
                'instanceName' => $whatsAppManager->getInstanceName(),
                'architectureVersion' => '10/10'
            ])->with('error', $qrResult['message'] ?? 'Erro ao gerar QR Code');

        } catch (\Exception $e) {
            Log::error('AdminController::generateQRCode - Erro na nova arquitetura', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error'
            ])->with('error', 'Erro interno: ' . $e->getMessage());
        }
    }

    /**
     * 🚀 Inicializa instância WhatsApp - Nova Arquitetura 10/10
     */
    public function initializeWhatsApp()
    {
        try {
            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => false,
                    'connectionStatus' => 'error'
                ])->with('error', 'Equipe não encontrada');
            }
            
            Log::info('🚀 AdminController::initializeWhatsApp - Nova Arquitetura 10/10', [
                'team_id' => $team->id,
                'user_id' => auth()->id()
            ]);
            
            // 🚀 Nova arquitetura com WhatsAppManager
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            $result = $whatsAppManager->initializeInstance();
            
            if ($result['success']) {
                $responseData = [
                    'hasGlobalConfig' => true,
                    'connectionStatus' => $result['status'] ?? 'connecting',
                    'instanceName' => $whatsAppManager->getInstanceName(),
                    'architectureVersion' => '10/10'
                ];
                
                // Adiciona QR Code se disponível
                if (isset($result['qr_code'])) {
                    $responseData['qrCode'] = $this->formatQRCodeForDisplay($result['qr_code']);
                }
                
                // Adiciona informações da instância se conectado
                if (isset($result['instance_info'])) {
                    $responseData['accountInfo'] = $result['instance_info'];
                    $responseData['connected'] = true;
                }
                
                return Inertia::render('Admin/WhatsApp', $responseData)
                    ->with('success', $result['message'] . ' (Nova Arquitetura 10/10)');
            }
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error',
                'instanceName' => $whatsAppManager->getInstanceName(),
                'architectureVersion' => '10/10'
            ])->with('error', $result['message']);
            
        } catch (\Exception $e) {
            Log::error('AdminController::initializeWhatsApp - Erro na nova arquitetura', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error'
            ])->with('error', 'Erro interno: ' . $e->getMessage());
        }
    }

    /**
     * 📡 POLLING QR CODE - Nova Arquitetura 10/10
     * Endpoint específico para polling automático do QR Code
     */
    public function getQRCodePolling()
    {
        try {
            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                return new JsonResponse([
                    'success' => false,
                    'has_qr_code' => false,
                    'message' => 'Equipe não encontrada'
                ]);
            }
            
            Log::info('🚀 AdminController::getQRCodePolling - Nova Arquitetura 10/10', [
                'team_id' => $team->id
            ]);

            // 🚀 Nova arquitetura com WhatsAppManager
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            // Primeiro verifica se já está conectado
            $statusResult = $whatsAppManager->getConnectionStatus();
            
            if ($statusResult['connected'] === true || $statusResult['state'] === 'open') {
                Log::info('🚀 Polling: WhatsApp já conectado - parando polling', [
                    'status' => $statusResult['state'],
                    'connected' => $statusResult['connected']
                ]);
                
                return new JsonResponse([
                    'success' => true,
                    'has_qr_code' => false,
                    'qr_code' => null,
                    'connected' => true,
                    'status' => $statusResult['state'],
                    'message' => 'WhatsApp conectado com sucesso!',
                    'timestamp' => now()->toISOString(),
                    'architecture_version' => '10/10'
                ]);
            }
            
            // Se não conectado, tenta obter QR Code
            $qrResult = $whatsAppManager->getQrCode();

            if ($qrResult['success'] && !empty($qrResult['qr_code'])) {
                $qrCodeFormatted = $this->formatQRCodeForDisplay($qrResult['qr_code']);

                Log::info('🚀 Polling: QR Code encontrado com nova arquitetura', [
                    'qr_code_length' => strlen($qrCodeFormatted),
                    'has_data_prefix' => str_starts_with($qrCodeFormatted, 'data:image/'),
                    'architecture_version' => '10/10'
                ]);

                return new JsonResponse([
                    'success' => true,
                    'has_qr_code' => true,
                    'qr_code' => $qrCodeFormatted,
                    'connected' => false,
                    'status' => $statusResult['state'] ?? 'connecting',
                    'message' => 'QR Code disponível (Nova Arquitetura)',
                    'timestamp' => now()->toISOString(),
                    'architecture_version' => '10/10'
                ]);
            }

            // QR Code não disponível ainda
            return new JsonResponse([
                'success' => true,
                'has_qr_code' => false,
                'qr_code' => null,
                'connected' => false,
                'status' => $statusResult['state'] ?? 'unknown',
                'message' => 'QR Code não disponível ainda',
                'timestamp' => now()->toISOString(),
                'architecture_version' => '10/10'
            ]);

        } catch (\Exception $e) {
            Log::error('AdminController::getQRCodePolling - Erro na nova arquitetura', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return new JsonResponse([
                'success' => false,
                'has_qr_code' => false,
                'message' => 'Erro ao buscar QR Code: ' . $e->getMessage(),
                'architecture_version' => '10/10'
            ]);
        }
    }
    
    /**
     * 🔧 FORMATO SEGURO DO QR CODE - CORREÇÃO DEFINITIVA
     * Formata o QR Code para exibição segura no browser
     */
    private function formatQRCodeForDisplay(string $qrCode): string
    {
        Log::info('🔧 formatQRCodeForDisplay - ANÁLISE DETALHADA', [
            'qr_code_length' => strlen($qrCode),
            'starts_with_data' => str_starts_with($qrCode, 'data:'),
            'starts_with_base64_chars' => $this->isValidBase64(substr($qrCode, 0, 20)),
            'first_50_chars' => substr($qrCode, 0, 50),
            'last_10_chars' => substr($qrCode, -10)
        ]);

        // 1. Se já tem prefixo data:image, verifica se é válido
        if (str_starts_with($qrCode, 'data:image/')) {
            Log::info('✅ QR Code já tem prefixo data:image - usando como está');
            return $qrCode;
        }
        
        // 2. Limpa possíveis caracteres extras ou quebras de linha
        $cleanQrCode = str_replace(["\n", "\r", " ", "\t"], '', $qrCode);
        
        // 3. Verifica se é base64 válido
        if (!$this->isValidBase64($cleanQrCode)) {
            Log::error('❌ QR Code não é base64 válido!', [
                'original_length' => strlen($qrCode),
                'clean_length' => strlen($cleanQrCode),
                'first_chars' => substr($cleanQrCode, 0, 30)
            ]);
            
            // Tenta corrigir removendo possíveis prefixos
            $cleanQrCode = $this->extractBase64FromString($qrCode);
        }
        
        // 4. Adiciona o prefixo correto
        $formatted = 'data:image/png;base64,' . $cleanQrCode;
        
        Log::info('✅ QR Code formatado com sucesso', [
            'original_length' => strlen($qrCode),
            'clean_length' => strlen($cleanQrCode),
            'formatted_length' => strlen($formatted),
            'is_valid_data_url' => str_starts_with($formatted, 'data:image/png;base64,')
        ]);
        
        return $formatted;
    }
    
    /**
     * Verifica se string é base64 válido
     */
    private function isValidBase64(string $string): bool
    {
        // Verifica se é base64 válido
        if (!preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $string)) {
            return false;
        }
        
        // Tenta decodificar
        $decoded = base64_decode($string, true);
        if ($decoded === false) {
            return false;
        }
        
        // Verifica se ao recodificar dá o mesmo resultado
        return base64_encode($decoded) === $string;
    }
    
    /**
     * Extrai base64 de uma string que pode ter prefixos
     */
    private function extractBase64FromString(string $string): string
    {
        // Remove possíveis prefixos conhecidos
        $patterns = [
            '/^data:image\/[^;]+;base64,/',  // data:image/png;base64,
            '/^[^,]*,/',                    // qualquer coisa até a primeira vírgula
        ];
        
        foreach ($patterns as $pattern) {
            $string = preg_replace($pattern, '', $string);
        }
        
        // Remove espaços e quebras
        return str_replace(["\n", "\r", " ", "\t"], '', $string);
    }

    /**
     * Desconecta o WhatsApp da instância do usuário atual
     * CORREÇÃO: Retorna Inertia response em vez de JSON para compatibilidade com router.visit
     */
    public function disconnectWhatsApp()
    {
        try {
            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => false,
                    'connectionStatus' => 'error'
                ])->with('error', 'Equipe não encontrada');
            }
            
            // 🚀 Nova arquitetura 10/10
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            Log::info('🚀 AdminController::disconnectWhatsApp - Nova Arquitetura 10/10', [
                'user_id' => auth()->id(),
                'team_id' => $team->id,
                'instance_name' => $whatsAppManager->getInstanceName()
            ]);
            
            $disconnectResult = $whatsAppManager->disconnect();
            
            if ($disconnectResult['success']) {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => true,
                    'connectionStatus' => 'disconnected',
                    'connected' => false,
                    'accountInfo' => null,
                    'instanceName' => $whatsAppManager->getInstanceName(),
                    'architectureVersion' => '10/10'
                ])->with('success', $disconnectResult['message'] . ' (Nova Arquitetura 10/10)');
            } else {
                return Inertia::render('Admin/WhatsApp', [
                    'hasGlobalConfig' => true,
                    'connectionStatus' => 'error',
                    'accountInfo' => null,
                    'instanceName' => $whatsAppManager->getInstanceName(),
                    'architectureVersion' => '10/10'
                ])->with('error', $disconnectResult['message']);
            }

        } catch (\Exception $e) {
            Log::error('AdminController::disconnectWhatsApp - Erro na nova arquitetura', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id()
            ]);
            
            return Inertia::render('Admin/WhatsApp', [
                'hasGlobalConfig' => true,
                'connectionStatus' => 'error',
                'accountInfo' => null
            ])->with('error', 'Erro interno ao desconectar WhatsApp: ' . $e->getMessage());
        }
    }



    /**
     * Verifica status da conexão WhatsApp em tempo real
     * Endpoint para verificação contínua a cada 30 segundos conforme guia
     */
    public function whatsappStatus(): \Illuminate\Http\JsonResponse
    {
        try {
            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                return new JsonResponse([
                    'status' => 'error',
                    'connected' => false,
                    'message' => 'Equipe não encontrada'
                ]);
            }
            
            // 🚀 Nova arquitetura 10/10
            $configManager = app(\App\Services\Refactored\ConfigurationManager::class);
            
            if (!$configManager->isEvolutionApiConfigured(1)) {
                return new JsonResponse([
                    'status' => 'not_configured',
                    'connected' => false,
                    'message' => 'WhatsApp não configurado',
                    'architecture_version' => '10/10'
                ]);
            }

            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            $statusResult = $whatsAppManager->getConnectionStatus();
            
            return new JsonResponse([
                'status' => $statusResult['state'] ?? $statusResult['status'] ?? 'unknown',
                'connected' => $statusResult['connected'] ?? false,
                'message' => $statusResult['message'] ?? 'Status não disponível',
                'color' => $statusResult['color'] ?? 'gray',
                'instance_info' => $statusResult['instance_info'] ?? null,
                'timestamp' => now()->toISOString(),
                'architecture_version' => '10/10'
            ]);

        } catch (\Exception $e) {
            Log::error('AdminController::whatsappStatus - Erro na nova arquitetura', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return new JsonResponse([
                'status' => 'error',
                'connected' => false,
                'message' => 'Erro ao verificar status',
                'architecture_version' => '10/10'
            ]);
        }
    }



    private function getDefaultConfigurations(): array
    {
        return [
            'general' => [
                'company_name' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Nome da sua empresa',
                ],
                'company_document' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'CNPJ da empresa',
                ],
                'company_email' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Email principal da empresa',
                ],
                'company_phone' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Telefone da empresa',
                ],
            ],
            'whatsapp' => [
                'whatsapp_api_url' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'URL da Evolution API (ex: https://api.evolutionapi.com)',
                ],
                'whatsapp_api_key' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Chave da API (API Key)',
                ],

                'whatsapp_enabled' => [
                    'default' => false,
                    'type' => 'boolean',
                    'description' => 'Habilitar integração WhatsApp',
                ],
            ],
            'fiscal' => [
                'tax_regime' => [
                    'default' => 'simples',
                    'type' => 'string',
                    'description' => 'Regime tributário (simples, presumido, real)',
                ],
                'default_tax_rate' => [
                    'default' => 0,
                    'type' => 'integer',
                    'description' => 'Taxa de imposto padrão (%)',
                ],
            ],
            'email' => [
                'smtp_host' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Servidor SMTP',
                ],
                'smtp_port' => [
                    'default' => 587,
                    'type' => 'integer',
                    'description' => 'Porta SMTP',
                ],
                'smtp_username' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Usuário SMTP',
                ],
                'smtp_password' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Senha SMTP',
                ],
            ],
            'mercado_pago' => [
                'mercado_pago_access_token' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Token de acesso do Mercado Pago',
                ],
                'mercado_pago_public_key' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Chave pública do Mercado Pago',
                ],
                'mercado_pago_enabled' => [
                    'default' => false,
                    'type' => 'boolean',
                    'description' => 'Habilitar integração com Mercado Pago',
                ],
                'mercado_pago_sandbox' => [
                    'default' => true,
                    'type' => 'boolean',
                    'description' => 'Usar ambiente de teste (sandbox)',
                ],
                'mercado_pago_webhook_secret' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Chave secreta para validação de webhooks',
                ],
            ],
            'google' => [
                'google_recaptcha_site_key' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Chave pública do Google reCAPTCHA',
                ],
                'google_recaptcha_secret_key' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Chave secreta do Google reCAPTCHA',
                ],
                'google_recaptcha_enabled' => [
                    'default' => false,
                    'type' => 'boolean',
                    'description' => 'Habilitar Google reCAPTCHA',
                ],
            ],
            'seo' => [
                'seo_app_name' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Nome da aplicação',
                ],
                'seo_description' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Descrição da aplicação (meta description)',
                ],
                'seo_keywords' => [
                    'default' => [],
                    'type' => 'json',
                    'description' => 'Palavras-chave para SEO',
                ],
                'seo_og_title' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Título Open Graph',
                ],
                'seo_og_description' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Descrição Open Graph',
                ],
                'seo_og_image' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'URL da imagem Open Graph',
                ],
                'seo_twitter_card' => [
                    'default' => 'summary',
                    'type' => 'string',
                    'description' => 'Tipo de Twitter Card (summary ou summary_large_image)',
                ],
                'seo_twitter_title' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Título Twitter Card',
                ],
                'seo_twitter_description' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Descrição Twitter Card',
                ],
                'seo_twitter_image' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'URL da imagem Twitter Card',
                ],
                'seo_favicon_path' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Caminho do favicon personalizado',
                ],
                'seo_logo_path' => [
                    'default' => '',
                    'type' => 'string',
                    'description' => 'Caminho do logo personalizado',
                ],
            ],
        ];
    }

    // 🧪 MÉTODOS DE TESTE DE MENSAGENS WHATSAPP
    public function testMessage(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'phone' => 'required|string|min:10|max:20',
                'text' => 'required|string|max:1000'
            ]);

            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Equipe não encontrada'
                ], 400);
            }

            // 🚀 Nova arquitetura 10/10
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            // Verificar se WhatsApp está conectado
            $statusResult = $whatsAppManager->getConnectionStatus();
            $status = $statusResult['state'] ?? $statusResult['status'] ?? 'unknown';
            if (!$statusResult['connected'] || ($status !== 'open' && $status !== 'connected')) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'WhatsApp não está conectado. Conecte primeiro para enviar mensagens de teste.',
                    'architecture_version' => '10/10'
                ], 400);
            }

            // Enviar mensagem usando nova arquitetura
            $response = $whatsAppManager->sendTextMessage($request->phone, $request->text);

            if ($response['success']) {
                Log::info('🚀 Mensagem de teste enviada com nova arquitetura', [
                    'phone' => $this->maskPhoneNumber($request->phone),
                    'text_length' => strlen($request->text),
                    'user_id' => auth()->id(),
                    'architecture_version' => '10/10'
                ]);

                return new JsonResponse([
                    'success' => true,
                    'message' => 'Mensagem de teste enviada com sucesso! (Nova Arquitetura 10/10)',
                    'architecture_version' => '10/10'
                ]);
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => $response['message'] ?? 'Erro ao enviar mensagem de teste',
                    'architecture_version' => '10/10'
                ], 400);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Dados inválidos: ' . implode(', ', $e->validator->errors()->all())
            ], 422);
        } catch (\Exception $e) {
            Log::error('AdminController::testMessage - Erro na nova arquitetura', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            
            return new JsonResponse([
                'success' => false,
                'message' => 'Erro interno do servidor',
                'architecture_version' => '10/10'
            ], 500);
        }
    }

    public function testFile(Request $request): JsonResponse
    {
        try {
            // Validação de entrada
            $request->validate([
                'phone' => 'required|string|min:10|max:15',
                'file' => 'required|file|max:5120', // 5MB máximo
                'caption' => 'nullable|string|max:1000'
            ]);
            
            $phone = $request->input('phone');
            $caption = $request->input('caption', '');
            $file = $request->file('file');
            
            // 🚀 Nova Arquitetura 10/10 - WhatsAppManager refatorado
            $team = auth()->user()->currentTeam;
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            // Verifica se o WhatsApp está conectado
            $statusResult = $whatsAppManager->getConnectionStatus();
            $status = $statusResult['state'] ?? $statusResult['status'] ?? 'unknown';
            
            if (!$statusResult['connected'] || !in_array($status, ['open', 'connected'])) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'WhatsApp não está conectado. Status atual: ' . $status,
                    'current_status' => $status
                ], 400);
            }
            
            // Salva arquivo temporariamente
            $tempPath = $file->store('temp', 'public');
            $fullPath = storage_path('app/public/' . $tempPath);
            
            // Verifica se arquivo foi salvo corretamente
            if (!file_exists($fullPath)) {
                Log::error('AdminController: Arquivo temporário não foi criado', [
                    'temp_path' => $tempPath,
                    'full_path' => $fullPath,
                    'team_id' => $team->id
                ]);
                
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erro ao salvar arquivo temporário'
                ], 500);
            }
            
            // Determina tipo de arquivo
            $mimeType = $file->getMimeType();
            $isImage = str_starts_with($mimeType, 'image/');
            
            // Envia arquivo baseado no tipo
            if ($isImage) {
                $result = $whatsAppManager->sendImage($phone, $fullPath, $caption);
            } else {
                $result = $whatsAppManager->sendDocument($phone, $fullPath, $caption);
            }
            
            // Remove arquivo temporário
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
            
            if ($result['success']) {
                Log::info('AdminController: Arquivo de teste enviado com sucesso', [
                    'phone' => $this->maskPhoneNumber($phone),
                    'file_type' => $isImage ? 'image' : 'document',
                    'file_name' => $file->getClientOriginalName(),
                    'team_id' => $team->id,
                    'architecture_version' => '10/10'
                ]);
                
                return new JsonResponse([
                    'success' => true,
                    'message' => $isImage ? 'Imagem enviada com sucesso!' : 'Documento enviado com sucesso!',
                    'file_type' => $isImage ? 'image' : 'document',
                    'file_name' => $file->getClientOriginalName()
                ]);
            } else {
                Log::warning('AdminController: Falha ao enviar arquivo de teste', [
                    'phone' => $this->maskPhoneNumber($phone),
                    'error' => $result['message'] ?? 'Erro desconhecido',
                    'team_id' => $team->id
                ]);
                
                return new JsonResponse([
                    'success' => false,
                    'message' => $result['message'] ?? 'Erro ao enviar arquivo'
                ], 400);
            }
            
        } catch (ValidationException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Dados inválidos: ' . implode(', ', $e->validator->errors()->all())
            ], 422);
            
        } catch (Exception $e) {
            Log::error('AdminController: Erro interno ao testar envio de arquivo', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return new JsonResponse([
                'success' => false,
                'message' => 'Erro interno do servidor'
            ], 500);
        }
    }

    /**
     * Mascara número de telefone para logs seguros (Nova Arquitetura 10/10)
     */
    private function maskPhoneNumber(string $number): string
    {
        if (strlen($number) <= 4) {
            return str_repeat('*', strlen($number));
        }
        
        return substr($number, 0, 2) . str_repeat('*', strlen($number) - 4) . substr($number, -2);
    }

    /**
     * Exibe lista de usuários SaaS (tenants)
     */
    public function saasUsers(): InertiaResponse
    {
        // Buscar usuários que têm role 'admin' em alguma equipe (proprietários de SaaS)
        $users = User::whereHas('roles', function($query) {
                $query->where('slug', 'admin');
            })
            ->with([
                'teams' => function($query) {
                    $query->withPivot('role_id')
                          ->withCount('users')
                          ->with(['teamSubscriptions.plan']);
                },
                'teamSubscriptions.plan'
            ])
            ->get();

        $activeUsers = $users->whereNotNull('email_verified_at')->count();
        $inactiveUsers = $users->whereNull('email_verified_at')->count();

        return Inertia::render('Admin/SaasUsers', [
            'saasUsers' => $users,
            'stats' => [
                'active' => $activeUsers,
                'inactive' => $inactiveUsers,
                'total' => $users->count()
            ]
        ]);
    }

    /**
     * Exibe detalhes de um usuário SaaS específico
     */
    public function showSaasUser(User $user): InertiaResponse
    {
        $user->load([
            'teams' => function($query) {
                $query->withPivot('role_id')
                      ->with(['users', 'teamSubscriptions.plan']);
            },
            'teamSubscriptions.plan'
        ]);

        return Inertia::render('Admin/SaasUserDetails', [
            'saasUser' => $user
        ]);
    }

    /**
     * Alterna o status de um usuário SaaS
     */
    public function toggleSaasUserStatus(User $user): \Illuminate\Http\RedirectResponse
    {
        $newStatus = $user->email_verified_at ? null : now();
        $user->update(['email_verified_at' => $newStatus]);

        $statusText = $newStatus ? 'ativado' : 'desativado';
        
        return redirect()->back()->with('success', "Usuário SaaS {$statusText} com sucesso!");
    }

    /**
     * Remove um usuário SaaS (soft delete)
     */
    public function deleteSaasUser(User $user): \Illuminate\Http\RedirectResponse
    {
        // Verificar se o usuário tem equipes ativas
        if ($user->ownedTeams()->count() > 0) {
            return redirect()->back()->with('error', 'Não é possível excluir um usuário que possui equipes ativas.');
        }

        $user->delete();
        
        return redirect()->route('admin.saas-users')->with('success', 'Usuário SaaS removido com sucesso!');
    }

    /**
     * Testa a conexão com o Mercado Pago
     */
    public function testMercadoPagoConnection(Request $request): JsonResponse
    {
        try {
            $accessToken = $request->input('access_token');
            $sandbox = $request->input('sandbox', true);
            
            if (!$accessToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access Token é obrigatório'
                ], 400);
            }
            
            // Determinar a URL base baseada no ambiente
            $baseUrl = $sandbox ? 'https://api.mercadopago.com' : 'https://api.mercadopago.com';
            
            // Configurar HTTP client com verificação SSL baseada no ambiente
            $httpClient = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json'
            ]);
            
            // Desabilitar verificação SSL em desenvolvimento
            if (app()->environment('local') || env('CURL_VERIFY_SSL', true) === false) {
                $httpClient = $httpClient->withOptions([
                    'verify' => false,
                    'timeout' => 30
                ]);
                
                Log::info('SSL verification disabled for Mercado Pago connection in development');
            }
            
            // Testar a conexão fazendo uma requisição para obter informações do usuário
            $response = $httpClient->get($baseUrl . '/users/me');
            
            if ($response->successful()) {
                $userData = $response->json();
                
                Log::info('Teste de conexão Mercado Pago bem-sucedido', [
                    'user_id' => $userData['id'] ?? 'N/A',
                    'email' => $userData['email'] ?? 'N/A',
                    'sandbox' => $sandbox
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Conexão com Mercado Pago estabelecida com sucesso!',
                    'user_info' => [
                        'id' => $userData['id'] ?? null,
                        'email' => $userData['email'] ?? null,
                        'country_id' => $userData['country_id'] ?? null,
                        'site_id' => $userData['site_id'] ?? null
                    ],
                    'environment' => $sandbox ? 'sandbox' : 'production'
                ]);
            } else {
                Log::warning('Falha no teste de conexão Mercado Pago', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Falha na autenticação. Verifique o Access Token.'
                ], 400);
            }
            
        } catch (\Exception $e) {
            Log::error('Erro no teste de conexão Mercado Pago', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro interno: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Limpar cache do sistema (apenas Super Admin)
     */
    public function clearCache(Request $request, string $type): JsonResponse
    {
        // Verificar se é super admin
        if (!auth()->user()->hasRole('super-admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Acesso negado. Apenas super administradores podem limpar cache.'
            ], 403);
        }

        try {
            $messages = [
                'config' => 'Cache de configuração limpo com sucesso!',
                'cache' => 'Cache da aplicação limpo com sucesso!',
                'view' => 'Cache de views limpo com sucesso!',
                'route' => 'Cache de rotas limpo com sucesso!'
            ];

            switch ($type) {
                case 'config':
                    \Artisan::call('config:clear');
                    break;
                case 'cache':
                    \Artisan::call('cache:clear');
                    break;
                case 'view':
                    \Artisan::call('view:clear');
                    break;
                case 'route':
                    \Artisan::call('route:clear');
                    break;
                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Tipo de cache inválido'
                    ], 400);
            }

            Log::info('Cache limpo com sucesso', [
                'type' => $type,
                'user_id' => auth()->id(),
                'team_id' => auth()->user()->current_team_id
            ]);

            return response()->json([
                'success' => true,
                'message' => $messages[$type] ?? 'Cache limpo com sucesso!'
            ]);

        } catch (\Exception $e) {
            Log::error('Erro ao limpar cache', [
                'type' => $type,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao limpar cache: ' . $e->getMessage()
            ], 500);
        }
    }
}