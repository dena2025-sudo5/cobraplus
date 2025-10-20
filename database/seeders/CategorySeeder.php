<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $team = Team::first();

        if (!$team) {
            return;
        }

        $categories = [
            [
                'name' => 'Eletrônicos',
                'description' => 'Produtos eletrônicos e gadgets em geral',
                'color' => '#3B82F6',
                'icon' => 'fas fa-mobile-alt',
                'sort_order' => 1,
            ],
            [
                'name' => 'Informática',
                'description' => 'Computadores, periféricos e acessórios',
                'color' => '#6366F1',
                'icon' => 'fas fa-laptop',
                'sort_order' => 2,
            ],
            [
                'name' => 'Casa e Jardim',
                'description' => 'Utensílios domésticos e ferramentas de jardim',
                'color' => '#10B981',
                'icon' => 'fas fa-home',
                'sort_order' => 3,
            ],
            [
                'name' => 'Roupas e Acessórios',
                'description' => 'Vestuário e acessórios em geral',
                'color' => '#F59E0B',
                'icon' => 'fas fa-tshirt',
                'sort_order' => 4,
            ],
            [
                'name' => 'Esportes',
                'description' => 'Equipamentos e roupas esportivas',
                'color' => '#EF4444',
                'icon' => 'fas fa-running',
                'sort_order' => 5,
            ],
            [
                'name' => 'Livros e Mídia',
                'description' => 'Livros, filmes, música e jogos',
                'color' => '#8B5CF6',
                'icon' => 'fas fa-book',
                'sort_order' => 6,
            ],
        ];

        foreach ($categories as $category) {
            Category::create([
                'team_id' => $team->id,
                ...$category,
            ]);
        }
    }
}