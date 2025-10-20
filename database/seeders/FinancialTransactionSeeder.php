<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FinancialTransaction;
use App\Models\Team;
use App\Models\Customer;
use App\Models\Product;
use Carbon\Carbon;

class FinancialTransactionSeeder extends Seeder
{
    public function run(): void
    {
        $team = Team::first();
        
        if (!$team) {
            return;
        }

        $customers = Customer::where('team_id', $team->id)->get();
        $products = Product::where('team_id', $team->id)->get();

        if ($customers->isEmpty() || $products->isEmpty()) {
            return;
        }

        $transactions = [
            // Contas a Receber
            [
                'customer_id' => $customers->random()->id,
                'product_id' => $products->random()->id,
                'type' => 'receivable',
                'amount' => 1500.00,
                'due_date' => Carbon::now()->addDays(15),
                'status' => 'pending',
                'description' => 'Serviço de consultoria em marketing digital',
                'category' => 'serviço',
                'notes' => 'Consultoria estratégica para campanha de lançamento do produto'
            ],
            [
                'customer_id' => $customers->random()->id,
                'product_id' => $products->random()->id,
                'type' => 'receivable',
                'amount' => 850.50,
                'due_date' => Carbon::now()->addDays(30),
                'status' => 'pending',
                'description' => 'Venda de produto eletrônico',
                'category' => 'produto_fisico',
                'notes' => 'Equipamento com garantia de 12 meses'
            ],
            [
                'customer_id' => $customers->random()->id,
                'product_id' => $products->random()->id,
                'type' => 'receivable',
                'amount' => 2200.00,
                'due_date' => Carbon::now()->subDays(5),
                'status' => 'overdue',
                'description' => 'Desenvolvimento de sistema personalizado',
                'category' => 'serviço',
                'notes' => 'Sistema de gestão customizado - urgente cobrança'
            ],
            [
                'customer_id' => $customers->random()->id,
                'product_id' => $products->random()->id,
                'type' => 'receivable',
                'amount' => 299.90,
                'due_date' => Carbon::now()->subDays(10),
                'status' => 'paid',
                'description' => 'Licença de software',
                'category' => 'produto_digital',
                'paid_at' => Carbon::now()->subDays(12),
                'payment_method' => 'PIX',
                'reference_number' => 'PIX123456789'
            ],
            [
                'customer_id' => $customers->random()->id,
                'product_id' => $products->random()->id,
                'type' => 'receivable',
                'amount' => 3500.00,
                'due_date' => Carbon::now()->addDays(45),
                'status' => 'pending',
                'description' => 'Projeto de website corporativo',
                'category' => 'serviço',
                'notes' => 'Inclui design, desenvolvimento e hospedagem por 6 meses'
            ],

            // Contas a Pagar
            [
                'customer_id' => $customers->random()->id,
                'product_id' => null,
                'type' => 'payable',
                'amount' => 1200.00,
                'due_date' => Carbon::now()->addDays(20),
                'status' => 'pending',
                'description' => 'Fornecedor de matéria-prima',
                'category' => 'fornecedor',
                'notes' => 'Pagamento mensal de insumos'
            ],
            [
                'customer_id' => $customers->random()->id,
                'product_id' => null,
                'type' => 'payable',
                'amount' => 650.00,
                'due_date' => Carbon::now()->addDays(10),
                'status' => 'pending',
                'description' => 'Serviços de terceirização',
                'category' => 'serviço',
                'notes' => 'Serviços de limpeza e manutenção'
            ],
            [
                'customer_id' => $customers->random()->id,
                'product_id' => null,
                'type' => 'payable',
                'amount' => 2800.00,
                'due_date' => Carbon::now()->subDays(3),
                'status' => 'overdue',
                'description' => 'Aluguel do escritório',
                'category' => 'despesa_fixa',
                'notes' => 'Aluguel mensal - vencimento dia 15'
            ],
            [
                'customer_id' => $customers->random()->id,
                'product_id' => null,
                'type' => 'payable',
                'amount' => 450.75,
                'due_date' => Carbon::now()->subDays(7),
                'status' => 'paid',
                'description' => 'Conta de energia elétrica',
                'category' => 'despesa_fixa',
                'paid_at' => Carbon::now()->subDays(8),
                'payment_method' => 'Débito Automático',
                'reference_number' => 'ENERGIA202507'
            ],
        ];

        foreach ($transactions as $transaction) {
            FinancialTransaction::create([
                ...$transaction,
                'team_id' => $team->id,
            ]);
        }
    }
}