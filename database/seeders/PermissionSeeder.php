<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // Dashboard
            ['name' => 'Ver Dashboard', 'module' => 'dashboard', 'action' => 'view', 'description' => 'Visualizar dashboard principal'],
            ['name' => 'Ver Métricas', 'module' => 'dashboard', 'action' => 'metrics', 'description' => 'Visualizar métricas e gráficos'],

            // Clientes
            ['name' => 'Listar Clientes', 'module' => 'customers', 'action' => 'index', 'description' => 'Listar todos os clientes'],
            ['name' => 'Ver Cliente', 'module' => 'customers', 'action' => 'show', 'description' => 'Visualizar detalhes do cliente'],
            ['name' => 'Criar Cliente', 'module' => 'customers', 'action' => 'create', 'description' => 'Criar novo cliente'],
            ['name' => 'Editar Cliente', 'module' => 'customers', 'action' => 'edit', 'description' => 'Editar dados do cliente'],
            ['name' => 'Excluir Cliente', 'module' => 'customers', 'action' => 'delete', 'description' => 'Excluir cliente'],

            // Produtos
            ['name' => 'Listar Produtos', 'module' => 'products', 'action' => 'index', 'description' => 'Listar todos os produtos'],
            ['name' => 'Ver Produto', 'module' => 'products', 'action' => 'show', 'description' => 'Visualizar detalhes do produto'],
            ['name' => 'Criar Produto', 'module' => 'products', 'action' => 'create', 'description' => 'Criar novo produto'],
            ['name' => 'Editar Produto', 'module' => 'products', 'action' => 'edit', 'description' => 'Editar dados do produto'],
            ['name' => 'Excluir Produto', 'module' => 'products', 'action' => 'delete', 'description' => 'Excluir produto'],
            ['name' => 'Gerenciar Estoque', 'module' => 'products', 'action' => 'stock', 'description' => 'Gerenciar estoque de produtos'],

            // Vendas
            ['name' => 'Listar Vendas', 'module' => 'sales', 'action' => 'index', 'description' => 'Listar todas as vendas'],
            ['name' => 'Ver Venda', 'module' => 'sales', 'action' => 'show', 'description' => 'Visualizar detalhes da venda'],
            ['name' => 'Criar Venda', 'module' => 'sales', 'action' => 'create', 'description' => 'Criar nova venda'],
            ['name' => 'Editar Venda', 'module' => 'sales', 'action' => 'edit', 'description' => 'Editar dados da venda'],
            ['name' => 'Cancelar Venda', 'module' => 'sales', 'action' => 'cancel', 'description' => 'Cancelar venda'],

            // Financeiro
            ['name' => 'Ver Financeiro', 'module' => 'financial', 'action' => 'view', 'description' => 'Visualizar módulo financeiro'],
            ['name' => 'Contas a Receber', 'module' => 'financial', 'action' => 'receivable', 'description' => 'Gerenciar contas a receber'],
            ['name' => 'Contas a Pagar', 'module' => 'financial', 'action' => 'payable', 'description' => 'Gerenciar contas a pagar'],
            ['name' => 'Relatórios Financeiros', 'module' => 'financial', 'action' => 'reports', 'description' => 'Gerar relatórios financeiros'],

            // Equipe
            ['name' => 'Gerenciar Equipe', 'module' => 'team', 'action' => 'manage', 'description' => 'Gerenciar membros da equipe'],
            ['name' => 'Convidar Usuários', 'module' => 'team', 'action' => 'invite', 'description' => 'Convidar novos usuários'],
            ['name' => 'Editar Permissões', 'module' => 'team', 'action' => 'permissions', 'description' => 'Editar permissões de usuários'],
            ['name' => 'Remover Usuários', 'module' => 'team', 'action' => 'remove', 'description' => 'Remover usuários da equipe'],

            // Configurações
            ['name' => 'Ver Configurações', 'module' => 'settings', 'action' => 'view', 'description' => 'Visualizar configurações'],
            ['name' => 'Editar Configurações', 'module' => 'settings', 'action' => 'edit', 'description' => 'Editar configurações do sistema'],
            ['name' => 'Configurações da Empresa', 'module' => 'settings', 'action' => 'company', 'description' => 'Configurar dados da empresa'],

            // Marketing
            ['name' => 'Ver Marketing', 'module' => 'marketing', 'action' => 'view', 'description' => 'Visualizar módulo de marketing'],
            ['name' => 'Campanhas', 'module' => 'marketing', 'action' => 'campaigns', 'description' => 'Gerenciar campanhas de marketing'],
            ['name' => 'Leads', 'module' => 'marketing', 'action' => 'leads', 'description' => 'Gerenciar leads'],

            // Relatórios
            ['name' => 'Ver Relatórios', 'module' => 'reports', 'action' => 'view', 'description' => 'Visualizar relatórios'],
            ['name' => 'Exportar Relatórios', 'module' => 'reports', 'action' => 'export', 'description' => 'Exportar relatórios'],
        ];

        foreach ($permissions as $permission) {
            Permission::create($permission);
        }
    }
}
