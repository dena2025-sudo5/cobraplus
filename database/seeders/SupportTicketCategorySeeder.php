<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SupportTicketCategory;
use Illuminate\Support\Str;

class SupportTicketCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Suporte Técnico',
                'slug' => 'suporte-tecnico',
                'description' => 'Problemas técnicos, bugs, erros no sistema',
                'color' => '#EF4444',
                'display_order' => 1,
            ],
            [
                'name' => 'Financeiro',
                'slug' => 'financeiro',
                'description' => 'Questões sobre pagamentos, faturas, planos',
                'color' => '#10B981',
                'display_order' => 2,
            ],
            [
                'name' => 'Dúvidas',
                'slug' => 'duvidas',
                'description' => 'Dúvidas sobre funcionalidades e uso do sistema',
                'color' => '#3B82F6',
                'display_order' => 3,
            ],
            [
                'name' => 'Solicitação de Recurso',
                'slug' => 'solicitacao-recurso',
                'description' => 'Sugestões de novas funcionalidades',
                'color' => '#8B5CF6',
                'display_order' => 4,
            ],
            [
                'name' => 'Relatório de Bug',
                'slug' => 'relatorio-bug',
                'description' => 'Reportar bugs e problemas encontrados',
                'color' => '#F59E0B',
                'display_order' => 5,
            ],
        ];

        foreach ($categories as $category) {
            SupportTicketCategory::updateOrCreate(
                [
                    'slug' => $category['slug'],
                    'is_system' => true,
                    'team_id' => null,
                ],
                array_merge($category, [
                    'is_system' => true,
                    'team_id' => null,
                    'is_active' => true,
                ])
            );
        }

        $this->command->info('✅ Categorias de suporte criadas com sucesso!');
    }
}
