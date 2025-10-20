<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Team;
use App\Models\Role;
use App\Models\Permission;
use App\Models\TeamSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SuperAdminController extends Controller
{
    /**
     * Dashboard do Super Admin
     */
    public function dashboard(): InertiaResponse
    {
        $stats = [
            'total_tenants' => User::whereHas('roles', function($query) {
                $query->where('slug', 'admin');
            })->count(),
            'active_tenants' => User::whereHas('roles', function($query) {
                $query->where('slug', 'admin');
            })->whereNotNull('email_verified_at')->count(),
            'total_teams' => Team::count(),
            'total_users' => User::count(),
            'total_subscriptions' => TeamSubscription::count(),
            'active_subscriptions' => TeamSubscription::where('status', 'active')->count(),
        ];

        // Últimos tenants criados
        $recentTenants = User::whereHas('roles', function($query) {
                $query->where('slug', 'admin');
            })
            ->with(['teams', 'teamSubscriptions.plan'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Estatísticas de crescimento mensal
        $monthlyGrowth = User::whereHas('roles', function($query) {
                $query->where('slug', 'admin');
            })
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->limit(12)
            ->get();

        return Inertia::render('SuperAdmin/Dashboard', [
            'stats' => $stats,
            'recentTenants' => $recentTenants,
            'monthlyGrowth' => $monthlyGrowth
        ]);
    }

    /**
     * Gerenciamento Global de Tenants
     */
    public function tenants(): InertiaResponse
    {
        $tenants = User::whereHas('roles', function($query) {
                $query->where('slug', 'admin');
            })
            ->with([
                'teams' => function($query) {
                    $query->withCount('users');
                },
                'teamSubscriptions.plan',
                'roles'
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        $plans = SubscriptionPlan::all();

        return Inertia::render('SuperAdmin/Tenants', [
            'tenants' => $tenants,
            'plans' => $plans
        ]);
    }

    /**
     * Criar novo tenant
     */
    public function createTenant(): InertiaResponse
    {
        $plans = SubscriptionPlan::all();
        
        return Inertia::render('SuperAdmin/CreateTenant', [
            'plans' => $plans
        ]);
    }

    /**
     * Armazenar novo tenant
     */
    public function storeTenant(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'company_name' => 'required|string|max:255',
            'plan_id' => 'nullable|exists:subscription_plans,id',
            'status' => 'required|in:active,inactive'
        ]);

        try {
            DB::transaction(function () use ($request) {
                // Criar usuário
                $user = User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    'email_verified_at' => $request->status === 'active' ? Carbon::now() : null,
                ]);

                // Criar equipe
                $team = Team::create([
                    'name' => $request->company_name,
                    'user_id' => $user->id,
                    'personal_team' => false,
                ]);

                // Definir equipe atual do usuário
                $user->update(['current_team_id' => $team->id]);

                // Atribuir role de admin e adicionar à equipe
                $adminRole = Role::where('slug', 'admin')->first();
                if (!$adminRole) {
                    // Fallback: usar o primeiro role disponível
                    $adminRole = Role::first();
                }
                
                if ($adminRole) {
                    // Adicionar usuário à equipe com role_id
                    $user->teams()->attach($team->id, ['role_id' => $adminRole->id]);
                    // Também usar assignRole para garantir consistência
                    $user->assignRole($adminRole, $team);
                }

                // Criar assinatura se plano foi selecionado
                if ($request->plan_id) {
                    TeamSubscription::create([
                        'team_id' => $team->id,
                        'plan_id' => $request->plan_id,
                        'status' => 'active',
                        'starts_at' => Carbon::now(),
                        'ends_at' => Carbon::now()->addMonth(),
                    ]);
                }
            });

            return redirect()->route('super-admin.tenants')
                ->with('success', 'Tenant criado com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Erro ao criar tenant: ' . $e->getMessage());
        }
    }

    /**
     * Ver detalhes de um tenant
     */
    public function showTenant(User $user): InertiaResponse
    {
        \Log::info('SuperAdmin: Visualizando detalhes do tenant', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'admin_user' => auth()->user()->email
        ]);

        try {
            // Refresh do modelo para garantir dados atualizados
            $user->refresh();
            
            $user->load([
                'teams' => function($query) {
                    $query->withCount('users')
                          ->with(['users.roles', 'teamSubscriptions.plan']);
                },
                'teamSubscriptions.plan',
                'roles'
            ]);

            \Log::info('SuperAdmin: Detalhes do tenant carregados com sucesso', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'tenant_status' => $user->email_verified_at ? 'ativo' : 'inativo',
                'teams_count' => $user->teams->count(),
                'subscriptions' => $user->teamSubscriptions->map(function($sub) {
                    return [
                        'id' => $sub->id,
                        'status' => $sub->status,
                        'plan_name' => $sub->plan->name ?? 'N/A'
                    ];
                }),
                'admin_user' => auth()->user()->email
            ]);

            return Inertia::render('SuperAdmin/TenantDetails', [
                'tenant' => $user
            ]);
        } catch (\Exception $e) {
            \Log::error('SuperAdmin: Erro ao carregar detalhes do tenant', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'admin_user' => auth()->user()->email
            ]);
            
            return back()->with('error', 'Erro ao carregar detalhes do tenant: ' . $e->getMessage());
        }
    }

    /**
     * Alternar status de um tenant
     */
    public function toggleTenantStatus(User $user): RedirectResponse
    {
        \Log::info('SuperAdmin: Tentando alterar status do tenant', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'current_status' => $user->email_verified_at ? 'ativo' : 'inativo',
            'admin_user' => auth()->user()->email
        ]);

        try {
            $newStatus = $user->email_verified_at ? null : Carbon::now();
            $user->update(['email_verified_at' => $newStatus]);

            $statusText = $newStatus ? 'ativado' : 'desativado';
            
            \Log::info('SuperAdmin: Status do tenant alterado com sucesso', [
                'user_id' => $user->id,
                'new_status' => $statusText,
                'admin_user' => auth()->user()->email
            ]);
            
            return back()->with('success', "Tenant {$statusText} com sucesso!");
        } catch (\Exception $e) {
            \Log::error('SuperAdmin: Erro ao alterar status do tenant', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'admin_user' => auth()->user()->email
            ]);
            
            return back()->with('error', 'Erro ao alterar status do tenant: ' . $e->getMessage());
        }
    }

    /**
     * Excluir tenant (soft delete)
     */
    public function deleteTenant(User $user): RedirectResponse
    {
        \Log::info('SuperAdmin: Iniciando processo de exclusão do tenant', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'teams_count' => $user->teams()->count(),
            'admin_user' => auth()->user()->email
        ]);

        // Verificar se é seguro excluir
        if ($user->teams()->count() > 1) {
            \Log::warning('SuperAdmin: Tentativa de excluir tenant com múltiplas equipes', [
                'user_id' => $user->id,
                'teams_count' => $user->teams()->count()
            ]);
            return back()->with('error', 'Não é possível excluir um tenant com múltiplas equipes.');
        }

        try {
            DB::transaction(function () use ($user) {
                // Excluir assinaturas
                $teamIds = $user->teams()->pluck('teams.id');
                \Log::info('SuperAdmin: Excluindo assinaturas das equipes', ['team_ids' => $teamIds->toArray()]);
                TeamSubscription::whereIn('team_id', $teamIds)->delete();
                
                // Excluir equipes
                \Log::info('SuperAdmin: Excluindo equipes do tenant');
                $user->teams()->delete();
                
                // Excluir usuário
                \Log::info('SuperAdmin: Excluindo usuário tenant');
                $user->delete();
            });
            
            \Log::info('SuperAdmin: Tenant excluído com sucesso', [
                'user_id' => $user->id,
                'admin_user' => auth()->user()->email
            ]);
            
            return redirect()->route('super-admin.tenants.index')
                ->with('success', 'Tenant removido com sucesso!');
        } catch (\Exception $e) {
            \Log::error('SuperAdmin: Erro ao excluir tenant', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'admin_user' => auth()->user()->email
            ]);
            
            return back()->with('error', 'Erro ao excluir tenant: ' . $e->getMessage());
        }
    }

    /**
     * Excluir tenant (método para rota destroy)
     */
    public function destroyTenant(User $user): RedirectResponse
    {
        \Log::info('SuperAdmin: Tentando excluir tenant via destroy', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'admin_user' => auth()->user()->email
        ]);
        
        return $this->deleteTenant($user);
    }

    /**
     * Alterar senha do tenant
     */
    public function changePassword(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        \Log::info('SuperAdmin: Alterando senha do tenant', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'admin_user' => auth()->user()->email
        ]);

        try {
            $user->update([
                'password' => Hash::make($request->password)
            ]);

            \Log::info('SuperAdmin: Senha do tenant alterada com sucesso', [
                'user_id' => $user->id,
                'admin_user' => auth()->user()->email
            ]);

            return back()->with('success', 'Senha alterada com sucesso!');
        } catch (\Exception $e) {
            \Log::error('SuperAdmin: Erro ao alterar senha do tenant', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'admin_user' => auth()->user()->email
            ]);

            return back()->with('error', 'Erro ao alterar senha: ' . $e->getMessage());
        }
    }

    /**
     * Adicionar plano ao tenant
     */
    public function addPlan(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'duration_months' => 'required|integer|min:1|max:12',
        ]);

        \Log::info('SuperAdmin: Adicionando plano ao tenant', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'plan_id' => $request->plan_id,
            'duration_months' => $request->duration_months,
            'admin_user' => auth()->user()->email
        ]);

        try {
            DB::transaction(function () use ($request, $user) {
                // Buscar a primeira equipe do usuário
                $team = $user->teams()->first();
                
                if (!$team) {
                    throw new \Exception('Usuário não possui equipe associada');
                }

                // Cancelar assinatura ativa existente
                TeamSubscription::where('team_id', $team->id)
                    ->whereIn('status', ['active', 'trial'])
                    ->update(['status' => 'cancelled']);

                // Criar nova assinatura
                TeamSubscription::create([
                    'team_id' => $team->id,
                    'plan_id' => $request->plan_id,
                    'status' => 'active',
                    'starts_at' => Carbon::now(),
                    'ends_at' => Carbon::now()->addMonths((int) $request->duration_months),
                ]);
            });

            \Log::info('SuperAdmin: Plano adicionado ao tenant com sucesso', [
                'user_id' => $user->id,
                'plan_id' => $request->plan_id,
                'admin_user' => auth()->user()->email
            ]);

            return back()->with('success', 'Plano adicionado com sucesso!');
        } catch (\Exception $e) {
            \Log::error('SuperAdmin: Erro ao adicionar plano ao tenant', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'admin_user' => auth()->user()->email
            ]);

            return back()->with('error', 'Erro ao adicionar plano: ' . $e->getMessage());
        }
    }

    /**
     * Gerenciamento Global de Usuários
     */
    public function users(): InertiaResponse
    {
        $users = User::with(['teams', 'roles', 'teamSubscriptions.plan'])
            ->orderBy('created_at', 'desc')
            ->get();

        $roles = Role::all();
        $teams = Team::all();

        return Inertia::render('SuperAdmin/Users', [
            'users' => $users,
            'roles' => $roles,
            'teams' => $teams
        ]);
    }

    /**
     * Acessar qualquer equipe (impersonation)
     */
    public function accessTeam(Team $team): RedirectResponse
    {
        $user = auth()->user();
        
        \Log::info('SuperAdmin: Tentando acessar equipe', [
            'team_id' => $team->id,
            'team_name' => $team->name,
            'current_team_id' => $user->current_team_id,
            'admin_user' => $user->email
        ]);
        
        try {
            // Salvar equipe original para poder voltar
            session(['original_team_id' => $user->current_team_id]);
            
            // Mudar para a equipe selecionada
            $user->update(['current_team_id' => $team->id]);
            
            \Log::info('SuperAdmin: Acesso à equipe realizado com sucesso', [
                'team_id' => $team->id,
                'team_name' => $team->name,
                'admin_user' => $user->email
            ]);
            
            // Redirecionar para o dashboard do tenant com contexto de super-admin
            return redirect()->route('dashboard')
                ->with('success', "Agora você está acessando a equipe: {$team->name}")
                ->with('super_admin_context', true);
        } catch (\Exception $e) {
            \Log::error('SuperAdmin: Erro ao acessar equipe', [
                'team_id' => $team->id,
                'error' => $e->getMessage(),
                'admin_user' => $user->email
            ]);
            
            return back()->with('error', 'Erro ao acessar equipe: ' . $e->getMessage());
        }
    }

    /**
     * Voltar para equipe original
     */
    public function returnToOriginalTeam(): RedirectResponse
    {
        $originalTeamId = session('original_team_id');
        
        if ($originalTeamId) {
            auth()->user()->update(['current_team_id' => $originalTeamId]);
            session()->forget('original_team_id');
            
            return redirect()->route('super-admin.dashboard')
                ->with('success', 'Retornado à sua equipe original.');
        }
        
        return back()->with('error', 'Não foi possível retornar à equipe original.');
    }

    /**
     * Configurações Globais do Sistema
     */
    public function systemSettings(): InertiaResponse
    {
        $settings = [
            'total_storage_used' => $this->getTotalStorageUsed(),
            'system_version' => config('app.version', '1.0.0'),
            'database_size' => $this->getDatabaseSize(),
            'active_sessions' => $this->getActiveSessions(),
        ];

        return Inertia::render('SuperAdmin/SystemSettings', [
            'settings' => $settings
        ]);
    }

    /**
     * Relatórios Globais
     */
    public function reports(): InertiaResponse
    {
        $reports = [
            'revenue_by_month' => $this->getRevenueByMonth(),
            'users_growth' => $this->getUsersGrowth(),
            'most_active_tenants' => $this->getMostActiveTenants(),
            'subscription_distribution' => $this->getSubscriptionDistribution(),
        ];

        return Inertia::render('SuperAdmin/Reports', [
            'reports' => $reports
        ]);
    }

    // Métodos auxiliares privados
    private function getTotalStorageUsed(): string
    {
        // Implementar lógica para calcular storage usado
        return '0 MB';
    }

    private function getDatabaseSize(): string
    {
        // Implementar lógica para calcular tamanho do banco
        return '0 MB';
    }

    private function getActiveSessions(): int
    {
        // Implementar lógica para contar sessões ativas
        return 0;
    }

    private function getRevenueByMonth(): array
    {
        // Implementar lógica para receita por mês
        return [];
    }

    private function getUsersGrowth(): array
    {
        return User::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->limit(12)
            ->get()
            ->toArray();
    }

    private function getMostActiveTenants(): array
    {
        return User::whereHas('roles', function($query) {
                $query->where('slug', 'admin');
            })
            ->withCount(['teams as activity_score'])
            ->orderBy('activity_score', 'desc')
            ->limit(10)
            ->get()
            ->toArray();
    }

    private function getSubscriptionDistribution(): array
    {
        return TeamSubscription::join('subscription_plans', 'team_subscriptions.plan_id', '=', 'subscription_plans.id')
            ->selectRaw('subscription_plans.name, COUNT(*) as count')
            ->groupBy('subscription_plans.name')
            ->get()
            ->toArray();
    }
}