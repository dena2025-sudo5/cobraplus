<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Criar roles básicas
        $adminRole = Role::create([
            'name' => 'Administrador',
            'slug' => 'admin',
            'description' => 'Acesso total ao sistema',
            'is_system_role' => true,
        ]);

        $managerRole = Role::create([
            'name' => 'Gerente',
            'slug' => 'manager',
            'description' => 'Acesso de gerência com algumas restrições',
            'is_system_role' => true,
        ]);

        $sellerRole = Role::create([
            'name' => 'Vendedor',
            'slug' => 'seller',
            'description' => 'Acesso focado em vendas e clientes',
            'is_system_role' => true,
        ]);

        $operatorRole = Role::create([
            'name' => 'Operador',
            'slug' => 'operator',
            'description' => 'Acesso limitado para operações básicas',
            'is_system_role' => true,
        ]);

        // Atribuir todas as permissões ao Admin
        $allPermissions = Permission::all();
        $adminRole->permissions()->attach($allPermissions);

        // Permissões do Gerente (tudo exceto algumas configurações críticas)
        $managerPermissions = Permission::whereNotIn('slug', [
            'settings-edit',
            'team-remove',
            'settings-company'
        ])->get();
        $managerRole->permissions()->attach($managerPermissions);

        // Permissões do Vendedor
        $sellerPermissions = Permission::whereIn('module', [
            'dashboard',
            'customers',
            'products',
            'sales'
        ])->whereNotIn('action', ['delete'])->get();
        $sellerRole->permissions()->attach($sellerPermissions);

        // Permissões do Operador
        $operatorPermissions = Permission::whereIn('slug', [
            'dashboard-view',
            'customers-index',
            'customers-show',
            'products-index',
            'products-show',
            'sales-index',
            'sales-show'
        ])->get();
        $operatorRole->permissions()->attach($operatorPermissions);
    }
}
