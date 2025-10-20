<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Team;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CustomTestDataSeeder extends Seeder
{
    /**
     * Cria 50 clientes, cada um com 1 dívida parcelada em 10x
     * Distribuição de vencimentos: algumas vencidas, outras hoje, outras futuras
     */
    public function run(): void
    {
        $this->command->info('🚀 Criando 50 clientes com dívidas parceladas em 10x...');

        // Buscar o primeiro time disponível
        $team = Team::first();
        
        if (!$team) {
            $this->command->error('❌ Nenhuma equipe encontrada. Execute primeiro os seeders de usuários/equipes.');
            return;
        }

        $this->command->info("✅ Time encontrado: {$team->name} (ID: {$team->id})");

        // Nomes fictícios para os clientes
        $firstNames = [
            'João', 'Maria', 'José', 'Ana', 'Pedro', 'Carla', 'Paulo', 'Juliana', 
            'Carlos', 'Fernanda', 'Ricardo', 'Patrícia', 'Marcos', 'Camila', 'Rafael',
            'Amanda', 'Lucas', 'Beatriz', 'Fernando', 'Larissa', 'Gabriel', 'Mariana',
            'Rodrigo', 'Isabela', 'Diego', 'Letícia', 'Bruno', 'Carolina', 'Thiago',
            'Gabriela', 'Gustavo', 'Aline', 'Leandro', 'Renata', 'Felipe', 'Daniela',
            'Vitor', 'Vanessa', 'André', 'Bruna', 'Marcelo', 'Priscila', 'Eduardo',
            'Tatiana', 'Fábio', 'Simone', 'Alexandre', 'Michele', 'Roberto', 'Cristina'
        ];

        $lastNames = [
            'Silva', 'Santos', 'Oliveira', 'Souza', 'Rodrigues', 'Ferreira', 'Alves',
            'Pereira', 'Lima', 'Gomes', 'Costa', 'Ribeiro', 'Martins', 'Carvalho',
            'Rocha', 'Almeida', 'Nascimento', 'Araújo', 'Melo', 'Barbosa', 'Cardoso',
            'Correia', 'Dias', 'Pinto', 'Monteiro', 'Mendes', 'Moreira', 'Freitas',
            'Teixeira', 'Vieira', 'Castro', 'Campos', 'Lopes', 'Fernandes', 'Cruz'
        ];

        $cities = [
            'São Paulo', 'Rio de Janeiro', 'Belo Horizonte', 'Brasília', 'Curitiba',
            'Porto Alegre', 'Salvador', 'Fortaleza', 'Recife', 'Manaus'
        ];

        $states = ['SP', 'RJ', 'MG', 'DF', 'PR', 'RS', 'BA', 'CE', 'PE', 'AM'];

        DB::beginTransaction();

        try {
            $createdCount = 0;
            $totalInstallments = 0;

            for ($i = 1; $i <= 50; $i++) {
                // Gerar dados do cliente
                $firstName = $firstNames[array_rand($firstNames)];
                $lastName = $lastNames[array_rand($lastNames)];
                $fullName = "{$firstName} {$lastName}";
                
                // Gerar CPF fictício (11 dígitos)
                $cpf = str_pad(rand(10000000000, 99999999999), 11, '0', STR_PAD_LEFT);
                
                // DDD aleatório (11 a 99)
                $ddd = rand(11, 99);
                $phone = "({$ddd}) 9" . rand(1000, 9999) . "-" . rand(1000, 9999);
                
                $email = strtolower(str_replace(' ', '.', $fullName)) . "@email.com";
                
                $cityIndex = array_rand($cities);
                $city = $cities[$cityIndex];
                $state = $states[$cityIndex];

                // Criar cliente
                $customer = Customer::create([
                    'team_id' => $team->id,
                    'name' => $fullName,
                    'document' => $cpf,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => [
                        'street' => 'Rua ' . $lastNames[array_rand($lastNames)],
                        'number' => (string) rand(1, 9999),
                        'complement' => rand(0, 1) ? 'Apto ' . rand(1, 500) : '',
                        'neighborhood' => 'Centro',
                        'city' => $city,
                        'state' => $state,
                        'zipcode' => rand(10000, 99999) . '-' . rand(100, 999)
                    ],
                    'status' => 'active',
                    'notes' => 'Cliente criado via seeder de teste'
                ]);

                // Criar dívida parcelada em 10x
                $totalAmount = rand(500, 5000); // Valor total entre R$ 500 e R$ 5000
                $installmentAmount = $totalAmount / 10;
                
                // Definir data de vencimento da primeira parcela
                // Distribuição:
                // - 30% dos clientes: primeira parcela vencida (1-60 dias atrás)
                // - 20% dos clientes: primeira parcela vence hoje
                // - 50% dos clientes: primeira parcela no futuro (1-30 dias)
                
                $random = rand(1, 100);
                if ($random <= 30) {
                    // 30% - Vencidas
                    $firstDueDate = Carbon::now()->subDays(rand(1, 60));
                } elseif ($random <= 50) {
                    // 20% - Hoje
                    $firstDueDate = Carbon::now();
                } else {
                    // 50% - Futuras
                    $firstDueDate = Carbon::now()->addDays(rand(1, 30));
                }

                // Criar transação pai (primeira parcela)
                $parentTransaction = FinancialTransaction::create([
                    'team_id' => $team->id,
                    'customer_id' => $customer->id,
                    'type' => 'receivable',
                    'amount' => $installmentAmount,
                    'due_date' => $firstDueDate->format('Y-m-d'),
                    'status' => $firstDueDate->isPast() && !$firstDueDate->isToday() ? 'overdue' : 'pending',
                    'description' => 'Parcela 1/10 - Mensalidade',
                    'category' => 'serviço',
                    'notes' => "Parcela 1 de 10 - Total: R$ " . number_format($totalAmount, 2, ',', '.'),
                    'is_recurring' => true,
                    'quantidade_mensalidades' => 10,
                    'ciclo_cobranca' => 'meses',
                    'intervalo_cobranca' => 1,
                    'installment_number' => 1,
                    'parent_transaction_id' => null
                ]);

                $totalInstallments++;

                // Criar as outras 9 parcelas
                for ($installmentNum = 2; $installmentNum <= 10; $installmentNum++) {
                    $dueDate = $firstDueDate->copy()->addMonths($installmentNum - 1);
                    
                    // Determinar status baseado na data
                    $status = 'pending';
                    if ($dueDate->isPast() && !$dueDate->isToday()) {
                        $status = 'overdue';
                    }

                    FinancialTransaction::create([
                        'team_id' => $team->id,
                        'customer_id' => $customer->id,
                        'type' => 'receivable',
                        'amount' => $installmentAmount,
                        'due_date' => $dueDate->format('Y-m-d'),
                        'status' => $status,
                        'description' => "Parcela {$installmentNum}/10 - Mensalidade",
                        'category' => 'serviço',
                        'notes' => "Parcela {$installmentNum} de 10 - Total: R$ " . number_format($totalAmount, 2, ',', '.'),
                        'is_recurring' => true,
                        'quantidade_mensalidades' => 10,
                        'ciclo_cobranca' => 'meses',
                        'intervalo_cobranca' => 1,
                        'installment_number' => $installmentNum,
                        'parent_transaction_id' => $parentTransaction->id
                    ]);

                    $totalInstallments++;
                }

                $createdCount++;
                
                // Mostrar progresso a cada 10 clientes
                if ($i % 10 === 0) {
                    $this->command->info("✅ {$i} clientes criados...");
                }
            }

            DB::commit();

            $this->command->info('');
            $this->command->info('🎉 ========================================');
            $this->command->info("✅ {$createdCount} clientes criados com sucesso!");
            $this->command->info("✅ {$totalInstallments} parcelas criadas!");
            $this->command->info("📊 Cada cliente possui 1 dívida parcelada em 10x");
            $this->command->info('🎉 ========================================');

        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('❌ Erro ao criar dados de teste: ' . $e->getMessage());
            $this->command->error('Stack trace: ' . $e->getTraceAsString());
        }
    }
}
