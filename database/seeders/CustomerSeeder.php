<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Customer;
use App\Models\Team;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $team = Team::first();
        
        if (!$team) {
            $this->command->info('Nenhuma equipe encontrada. Execute primeiro os seeders de usuários/equipes.');
            return;
        }

        $customers = [
            [
                'name' => 'João Silva',
                'document' => '12345678901',
                'email' => 'joao.silva@email.com',
                'phone' => '11987654321',
                'address' => [
                    'street' => 'Rua das Flores, 123',
                    'number' => '123',
                    'complement' => 'Apto 45',
                    'neighborhood' => 'Centro',
                    'city' => 'São Paulo',
                    'state' => 'SP',
                    'zipcode' => '01234-567'
                ],
                'notes' => 'Cliente preferencial, sempre pontual nos pagamentos.',
                'status' => 'active',
                'team_id' => $team->id,
            ],
            [
                'name' => 'Maria Santos',
                'document' => '98765432100',
                'email' => 'maria.santos@email.com',
                'phone' => '11976543210',
                'address' => [
                    'street' => 'Av. Paulista',
                    'number' => '1000',
                    'complement' => 'Sala 501',
                    'neighborhood' => 'Bela Vista',
                    'city' => 'São Paulo',
                    'state' => 'SP',
                    'zipcode' => '01310-100'
                ],
                'notes' => 'Empresa de tecnologia, compra produtos em grande volume.',
                'status' => 'active',
                'team_id' => $team->id,
            ],
            [
                'name' => 'Pedro Costa',
                'document' => '11111111111',
                'email' => 'pedro.costa@email.com',
                'phone' => '11965432109',
                'address' => [
                    'street' => 'Rua Augusta',
                    'number' => '500',
                    'complement' => '',
                    'neighborhood' => 'Consolação',
                    'city' => 'São Paulo',
                    'state' => 'SP',
                    'zipcode' => '01305-000'
                ],
                'notes' => '',
                'status' => 'active',
                'team_id' => $team->id,
            ],
            [
                'name' => 'Ana Oliveira',
                'document' => '22222222222',
                'email' => 'ana.oliveira@email.com',
                'phone' => '11954321098',
                'address' => [
                    'street' => 'Rua do Comércio',
                    'number' => '789',
                    'complement' => 'Loja 3',
                    'neighborhood' => 'Vila Madalena',
                    'city' => 'São Paulo',
                    'state' => 'SP',
                    'zipcode' => '05435-010'
                ],
                'notes' => 'Loja de roupas, cliente desde 2020.',
                'status' => 'active',
                'team_id' => $team->id,
            ],
            [
                'name' => 'TechCorp LTDA',
                'document' => '12345678000195',
                'email' => 'contato@techcorp.com.br',
                'phone' => '1133334444',
                'address' => [
                    'street' => 'Av. Faria Lima',
                    'number' => '2000',
                    'complement' => 'Torre A - 15º andar',
                    'neighborhood' => 'Itaim Bibi',
                    'city' => 'São Paulo',
                    'state' => 'SP',
                    'zipcode' => '04538-132'
                ],
                'notes' => 'Empresa de desenvolvimento de software. Negociação especial para volumes acima de R$ 10.000.',
                'status' => 'active',
                'team_id' => $team->id,
            ],
            [
                'name' => 'Carlos Mendes',
                'document' => '33333333333',
                'email' => 'carlos.mendes@email.com',
                'phone' => '11943210987',
                'address' => null,
                'notes' => 'Cliente em período de teste.',
                'status' => 'inactive',
                'team_id' => $team->id,
            ],
        ];

        foreach ($customers as $customerData) {
            Customer::create($customerData);
        }

        $this->command->info('Clientes de teste criados com sucesso!');
    }
}
