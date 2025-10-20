<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $team = Team::first();

        if (!$team) {
            return;
        }

        $categories = Category::where('team_id', $team->id)->get();

        $products = [
            // Eletrônicos
            [
                'category_name' => 'Eletrônicos',
                'products' => [
                    [
                        'name' => 'Smartphone Galaxy A54',
                        'description' => 'Smartphone Samsung Galaxy A54 5G 128GB',
                        'sku' => 'GALAXY-A54-128',
                        'price' => 1299.90,
                        'cost_price' => 950.00,
                        'stock_quantity' => 25,
                        'min_stock' => 5,
                        'unit' => 'UN',
                        'barcode' => '7891234567890',
                        'weight' => 0.202,
                    ],
                    [
                        'name' => 'Fone Bluetooth JBL',
                        'description' => 'Fone de ouvido Bluetooth JBL Tune 510BT',
                        'sku' => 'JBL-TUNE-510BT',
                        'price' => 199.90,
                        'cost_price' => 120.00,
                        'stock_quantity' => 45,
                        'min_stock' => 10,
                        'unit' => 'UN',
                        'weight' => 0.160,
                    ],
                ]
            ],
            // Informática
            [
                'category_name' => 'Informática',
                'products' => [
                    [
                        'name' => 'Notebook Lenovo IdeaPad',
                        'description' => 'Notebook Lenovo IdeaPad 3 Intel Core i5 8GB 256GB SSD',
                        'sku' => 'LENOVO-IP3-I5',
                        'price' => 2599.90,
                        'cost_price' => 1980.00,
                        'stock_quantity' => 8,
                        'min_stock' => 2,
                        'unit' => 'UN',
                        'weight' => 1.650,
                        'dimensions' => ['height' => 2.0, 'width' => 35.9, 'depth' => 23.6],
                    ],
                    [
                        'name' => 'Mouse Gamer Logitech',
                        'description' => 'Mouse Gamer Logitech G502 HERO RGB',
                        'sku' => 'LOGI-G502-HERO',
                        'price' => 289.90,
                        'cost_price' => 180.00,
                        'stock_quantity' => 35,
                        'min_stock' => 8,
                        'unit' => 'UN',
                        'weight' => 0.121,
                    ],
                ]
            ],
            // Casa e Jardim
            [
                'category_name' => 'Casa e Jardim',
                'products' => [
                    [
                        'name' => 'Panela de Pressão 6L',
                        'description' => 'Panela de Pressão Tramontina Inox 6 Litros',
                        'sku' => 'TRAMON-PP-6L',
                        'price' => 159.90,
                        'cost_price' => 95.00,
                        'stock_quantity' => 20,
                        'min_stock' => 5,
                        'unit' => 'UN',
                        'weight' => 1.800,
                    ],
                    [
                        'name' => 'Aspirador de Pó WAP',
                        'description' => 'Aspirador de Pó e Água WAP GTW Inox 20L',
                        'sku' => 'WAP-GTW-20L',
                        'price' => 459.90,
                        'cost_price' => 320.00,
                        'stock_quantity' => 12,
                        'min_stock' => 3,
                        'unit' => 'UN',
                        'weight' => 6.500,
                    ],
                ]
            ],
        ];

        foreach ($products as $categoryData) {
            $category = $categories->where('name', $categoryData['category_name'])->first();
            
            if ($category) {
                foreach ($categoryData['products'] as $productData) {
                    Product::create([
                        'team_id' => $team->id,
                        'category_id' => $category->id,
                        ...$productData,
                    ]);
                }
            }
        }
    }
}