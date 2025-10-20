<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SaleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $team = \App\Models\Team::first();
        if (!$team) {
            $this->command->info('⚠️ Nenhuma equipe encontrada. Execute o TeamSeeder primeiro.');
            return;
        }

        $users = \App\Models\User::where('current_team_id', $team->id)->get();
        $customers = \App\Models\Customer::where('team_id', $team->id)->get();
        $products = \App\Models\Product::where('team_id', $team->id)->get();

        if ($users->isEmpty() || $products->isEmpty()) {
            $this->command->info('⚠️ Usuários ou produtos não encontrados. Execute os seeders necessários primeiro.');
            return;
        }

        $this->command->info('🛒 Criando vendas demo...');

        // Vendas dos últimos 30 dias
        $salesData = [
            [
                'customer_id' => $customers->first()?->id,
                'user_id' => $users->first()->id,
                'sale_date' => \Carbon\Carbon::now()->subDays(25),
                'status' => 'completed',
                'payment_method' => 'cash',
                'items' => [
                    ['product_id' => $products->get(0)->id, 'quantity' => 2, 'unit_price' => 150.00],
                    ['product_id' => $products->get(1)->id, 'quantity' => 1, 'unit_price' => 89.90],
                ],
                'notes' => 'Venda à vista com desconto de 5%'
            ],
            [
                'customer_id' => $customers->get(1)?->id,
                'user_id' => $users->first()->id,
                'sale_date' => \Carbon\Carbon::now()->subDays(20),
                'status' => 'completed',
                'payment_method' => 'pix',
                'items' => [
                    ['product_id' => $products->get(2)->id, 'quantity' => 1, 'unit_price' => 299.99],
                    ['product_id' => $products->get(3)->id, 'quantity' => 3, 'unit_price' => 45.00],
                ],
                'notes' => 'Cliente fidelizado, pagamento via PIX'
            ],
            [
                'customer_id' => $customers->get(2)?->id,
                'user_id' => $users->last()->id,
                'sale_date' => \Carbon\Carbon::now()->subDays(15),
                'status' => 'completed',
                'payment_method' => 'card',
                'items' => [
                    ['product_id' => $products->get(4)->id, 'quantity' => 2, 'unit_price' => 75.50],
                    ['product_id' => $products->get(0)->id, 'quantity' => 1, 'unit_price' => 150.00],
                ],
                'notes' => 'Pagamento no cartão de crédito'
            ],
            [
                'customer_id' => null, // Venda balcão
                'user_id' => $users->first()->id,
                'sale_date' => \Carbon\Carbon::now()->subDays(10),
                'status' => 'completed',
                'payment_method' => 'cash',
                'items' => [
                    ['product_id' => $products->get(1)->id, 'quantity' => 2, 'unit_price' => 89.90],
                ],
                'notes' => 'Venda de balcão - cliente não cadastrado'
            ],
            [
                'customer_id' => $customers->get(3)?->id,
                'user_id' => $users->last()->id,
                'sale_date' => \Carbon\Carbon::now()->subDays(7),
                'status' => 'pending',
                'payment_method' => 'installment',
                'due_date' => \Carbon\Carbon::now()->addDays(15),
                'items' => [
                    ['product_id' => $products->get(2)->id, 'quantity' => 1, 'unit_price' => 299.99],
                    ['product_id' => $products->get(5)->id, 'quantity' => 2, 'unit_price' => 120.00],
                ],
                'notes' => 'Venda parcelada - aguardando pagamento'
            ],
            [
                'customer_id' => $customers->get(4)?->id,
                'user_id' => $users->first()->id,
                'sale_date' => \Carbon\Carbon::now()->subDays(3),
                'status' => 'completed',
                'payment_method' => 'bank_transfer',
                'items' => [
                    ['product_id' => $products->get(3)->id, 'quantity' => 4, 'unit_price' => 45.00],
                    ['product_id' => $products->get(4)->id, 'quantity' => 1, 'unit_price' => 75.50],
                ],
                'notes' => 'Transferência bancária confirmada'
            ],
            [
                'customer_id' => $customers->get(5)?->id,
                'user_id' => $users->last()->id,
                'sale_date' => \Carbon\Carbon::now()->subDays(1),
                'status' => 'pending',
                'payment_method' => 'pix',
                'due_date' => \Carbon\Carbon::now()->addDays(3),
                'items' => [
                    ['product_id' => $products->get(0)->id, 'quantity' => 1, 'unit_price' => 150.00],
                    ['product_id' => $products->get(1)->id, 'quantity' => 1, 'unit_price' => 89.90],
                    ['product_id' => $products->get(5)->id, 'quantity' => 1, 'unit_price' => 120.00],
                ],
                'notes' => 'Aguardando confirmação do PIX'
            ],
            [
                'customer_id' => $customers->first()?->id,
                'user_id' => $users->first()->id,
                'sale_date' => \Carbon\Carbon::now(),
                'status' => 'pending',
                'payment_method' => 'card',
                'due_date' => \Carbon\Carbon::now()->addDays(5),
                'items' => [
                    ['product_id' => $products->get(2)->id, 'quantity' => 2, 'unit_price' => 299.99],
                ],
                'notes' => 'Venda de hoje - processando pagamento'
            ],
        ];

        foreach ($salesData as $saleData) {
            // Calcular totais
            $subtotal = collect($saleData['items'])->sum(fn($item) => $item['quantity'] * $item['unit_price']);
            $discount = $saleData['payment_method'] === 'cash' ? $subtotal * 0.05 : 0; // 5% desconto à vista
            $total = $subtotal - $discount;

            // Criar venda
            $sale = \App\Models\Sale::create([
                'team_id' => $team->id,
                'customer_id' => $saleData['customer_id'],
                'user_id' => $saleData['user_id'],
                'sale_date' => $saleData['sale_date'],
                'due_date' => $saleData['due_date'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'status' => $saleData['status'],
                'payment_method' => $saleData['payment_method'],
                'notes' => $saleData['notes'],
            ]);

            // Criar itens
            foreach ($saleData['items'] as $itemData) {
                \App\Models\SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                ]);
            }

            $this->command->info("✅ Venda {$sale->sale_number} criada com sucesso!");
        }

        $this->command->info('🎉 Vendas demo criadas com sucesso!');
    }
}
