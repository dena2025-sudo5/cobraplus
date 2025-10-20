<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Team;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Facades\Hash;

class GlobalSearchTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Usar team existente ou criar um simples
        $testTeam = Team::first();
        if (!$testTeam) {
            // Criar usuário simples
            $testUser = User::create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);

            // Criar team simples
            $testTeam = Team::create([
                'name' => 'Test Team',
                'user_id' => $testUser->id,
                'personal_team' => true,
            ]);

            $testUser->update(['current_team_id' => $testTeam->id]);
        }

        // Criar categorias de teste
        $categories = [
            ['name' => 'Eletrônicos', 'description' => 'Produtos eletrônicos em geral', 'color' => '#3B82F6'],
            ['name' => 'Roupas', 'description' => 'Vestuário e acessórios', 'color' => '#10B981'],
            ['name' => 'Casa e Decoração', 'description' => 'Itens para casa e decoração', 'color' => '#F59E0B'],
        ];

        foreach ($categories as $categoryData) {
            $category = Category::where('team_id', $testTeam->id)
                ->where('name', $categoryData['name'])->first();
            
            if (!$category) {
                Category::create(array_merge($categoryData, [
                    'team_id' => $testTeam->id,
                    'is_active' => true,
                    'sort_order' => 1,
                ]));
            }
        }

        $electronicsCategory = Category::where('team_id', $testTeam->id)->where('name', 'Eletrônicos')->first();
        $clothingCategory = Category::where('team_id', $testTeam->id)->where('name', 'Roupas')->first();

        // Criar produtos de teste
        $products = [
            [
                'name' => 'iPhone 15 Pro',
                'sku' => 'IPH15PRO',
                'description' => 'Smartphone Apple iPhone 15 Pro 256GB',
                'price' => 8999.99,
                'stock_quantity' => 10,
                'category_id' => $electronicsCategory?->id,
            ],
            [
                'name' => 'MacBook Air M2',
                'sku' => 'MBA-M2',
                'description' => 'Notebook Apple MacBook Air com chip M2',
                'price' => 12499.99,
                'stock_quantity' => 5,
                'category_id' => $electronicsCategory?->id,
            ],
            [
                'name' => 'Camiseta Nike',
                'sku' => 'NIKE-TEE-01',
                'description' => 'Camiseta esportiva Nike 100% algodão',
                'price' => 89.99,
                'stock_quantity' => 50,
                'category_id' => $clothingCategory?->id,
            ],
            [
                'name' => 'Tênis Adidas',
                'sku' => 'ADIDAS-RUN',
                'description' => 'Tênis Adidas para corrida ultraboost',
                'price' => 299.99,
                'stock_quantity' => 25,
                'category_id' => $clothingCategory?->id,
            ],
        ];

        foreach ($products as $productData) {
            $product = Product::where('team_id', $testTeam->id)
                ->where('sku', $productData['sku'])->first();
            
            if (!$product) {
                Product::create(array_merge($productData, [
                    'team_id' => $testTeam->id,
                    'is_active' => true,
                ]));
            }
        }

        // Criar clientes de teste
        $customers = [
            [
                'name' => 'João Silva Santos',
                'email' => 'joao@example.com',
                'document' => '123.456.789-00',
                'phone' => '(11) 99999-9999',
            ],
            [
                'name' => 'Maria Oliveira Costa',
                'email' => 'maria@example.com',
                'document' => '987.654.321-00',
                'phone' => '(21) 88888-8888',
            ],
            [
                'name' => 'Pedro Rodrigues Lima',
                'email' => 'pedro@example.com',
                'document' => '456.789.123-00',
                'phone' => '(31) 77777-7777',
            ],
            [
                'name' => 'Ana Paula Ferreira',
                'email' => 'ana@example.com',
                'document' => '789.123.456-00',
                'phone' => '(41) 66666-6666',
            ],
        ];

        foreach ($customers as $customerData) {
            $customer = Customer::where('team_id', $testTeam->id)
                ->where('email', $customerData['email'])->first();
            
            if (!$customer) {
                Customer::create(array_merge($customerData, [
                    'team_id' => $testTeam->id,
                    'status' => 'active',
                ]));
            }
        }

        $this->command->info('Dados de teste criados com sucesso!');
        $this->command->info("Team: {$testTeam->name}");
    }
}
