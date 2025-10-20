<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Role;
use App\Models\Permission;
use App\Models\User;
use App\Models\Team;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Criar role de Super Admin
        $superAdminRole = Role::create([
            'name' => 'Super Administrador',
            'slug' => 'super-admin',
            'description' => 'Controle total do sistema, gerenciamento de tenants e administração global'
        ]);

        // Criar permissões específicas para Super Admin
        $superAdminPermissions = [
            // Gestão Global do Sistema
            ['name' => 'Administração Global', 'slug' => 'global-admin', 'module' => 'system', 'action' => 'admin'],
            ['name' => 'Gerenciar Tenants', 'slug' => 'tenants-manage', 'module' => 'tenants', 'action' => 'manage'],
            ['name' => 'Ver Todos os Tenants', 'slug' => 'tenants-view-all', 'module' => 'tenants', 'action' => 'view-all'],
            ['name' => 'Criar Tenants', 'slug' => 'tenants-create', 'module' => 'tenants', 'action' => 'create'],
            ['name' => 'Editar Tenants', 'slug' => 'tenants-edit', 'module' => 'tenants', 'action' => 'edit'],
            ['name' => 'Excluir Tenants', 'slug' => 'tenants-delete', 'module' => 'tenants', 'action' => 'delete'],
            ['name' => 'Ativar/Desativar Tenants', 'slug' => 'tenants-toggle-status', 'module' => 'tenants', 'action' => 'toggle-status'],
            
            // Gestão de Usuários Globais
            ['name' => 'Ver Todos os Usuários', 'slug' => 'users-view-all', 'module' => 'users', 'action' => 'view-all'],
            ['name' => 'Gerenciar Usuários Globalmente', 'slug' => 'users-manage-global', 'module' => 'users', 'action' => 'manage-global'],
            ['name' => 'Alterar Roles de Qualquer Usuário', 'slug' => 'users-change-roles-global', 'module' => 'users', 'action' => 'change-roles-global'],
            
            // Configurações do Sistema
            ['name' => 'Configurações Globais', 'slug' => 'system-config-global', 'module' => 'system', 'action' => 'config-global'],
            ['name' => 'Gerenciar Planos', 'slug' => 'plans-manage', 'module' => 'plans', 'action' => 'manage'],
            ['name' => 'Configurar Assinaturas', 'slug' => 'subscriptions-manage', 'module' => 'subscriptions', 'action' => 'manage'],
            
            // Relatórios e Analytics Globais
            ['name' => 'Relatórios Globais', 'slug' => 'reports-global', 'module' => 'reports', 'action' => 'global'],
            ['name' => 'Analytics do Sistema', 'slug' => 'analytics-system', 'module' => 'analytics', 'action' => 'system'],
            
            // Acesso a Qualquer Equipe
            ['name' => 'Acessar Qualquer Equipe', 'slug' => 'teams-access-any', 'module' => 'teams', 'action' => 'access-any'],
            ['name' => 'Gerenciar Qualquer Equipe', 'slug' => 'teams-manage-any', 'module' => 'teams', 'action' => 'manage-any'],
            
            // Logs e Auditoria
            ['name' => 'Ver Logs do Sistema', 'slug' => 'logs-view', 'module' => 'logs', 'action' => 'view'],
            ['name' => 'Auditoria Completa', 'slug' => 'audit-full', 'module' => 'audit', 'action' => 'full'],
        ];

        // Criar as permissões
        $permissionIds = [];
        foreach ($superAdminPermissions as $permissionData) {
            $permission = Permission::firstOrCreate(
                ['slug' => $permissionData['slug']],
                $permissionData
            );
            $permissionIds[] = $permission->id;
        }

        // Atribuir todas as permissões existentes + novas ao Super Admin
        $allPermissions = Permission::all()->pluck('id')->toArray();
        $superAdminRole->permissions()->sync($allPermissions);

        // Atribuir role de Super Admin ao usuário admin
        $admin = User::where('email', 'admin@cobraplus.com')->first();
        if ($admin) {
            // Remover role atual se existir
            $admin->roles()->detach();
            
            // Atribuir role de Super Admin
            $team = Team::find($admin->current_team_id);
            if ($team) {
                $admin->assignRole($superAdminRole, $team);
            }
            
            // Super admin bypass: definir como totalmente verificado
            $admin->update([
                'verification_status' => 'verified',
                'email_verified_at' => now(),
                'whatsapp_verified_at' => now(),
            ]);
            
            echo "✅ Admin promovido a Super Administrador e totalmente verificado!\n";
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remover role de Super Admin do usuário admin
        $admin = User::where('email', 'admin@cobraplus.com')->first();
        if ($admin) {
            $superAdminRole = Role::where('slug', 'super-admin')->first();
            if ($superAdminRole) {
                $admin->roles()->detach($superAdminRole->id);
                
                // Reativar role de admin comum
                $adminRole = Role::where('slug', 'admin')->first();
                if ($adminRole) {
                    $admin->roles()->attach($adminRole->id, [
                        'team_id' => $admin->current_team_id,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }
        }

        // Remover permissões específicas de Super Admin
        $superAdminPermissionSlugs = [
            'global-admin', 'tenants-manage', 'tenants-view-all', 'tenants-create',
            'tenants-edit', 'tenants-delete', 'tenants-toggle-status', 'users-view-all',
            'users-manage-global', 'users-change-roles-global', 'system-config-global',
            'plans-manage', 'subscriptions-manage', 'reports-global', 'analytics-system',
            'teams-access-any', 'teams-manage-any', 'logs-view', 'audit-full'
        ];
        
        Permission::whereIn('slug', $superAdminPermissionSlugs)->delete();
        
        // Remover role de Super Admin
        Role::where('slug', 'super-admin')->delete();
    }
};