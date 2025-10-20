<?php

namespace Database\Seeders;

use App\Models\SystemConfiguration;
use Illuminate\Database\Seeder;

class MercadoPagoConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🔧 Configurando credenciais do Mercado Pago...');
        
        // Configurações do Mercado Pago para o time padrão (ID 1)
        $teamId = 1;
        
        $configurations = [
            [
                'key' => 'mercado_pago_access_token',
                'value' => '',
                'type' => 'string',
                'description' => 'Token de acesso do Mercado Pago',
                'group' => 'general',
                'team_id' => 1,
            ],
            [
                'key' => 'mercado_pago_public_key',
                'value' => '',
                'type' => 'string',
                'description' => 'Chave pública do Mercado Pago',
                'group' => 'general',
                'team_id' => 1,
            ],
            [
                'key' => 'mercado_pago_enabled',
                'value' => false,
                'type' => 'boolean',
                'description' => 'Habilitar integração com Mercado Pago',
                'group' => 'general',
                'team_id' => 1,
            ],
            [
                'key' => 'mercado_pago_sandbox',
                'value' => true,
                'type' => 'boolean',
                'description' => 'Usar ambiente de teste (sandbox)',
                'group' => 'general',
                'team_id' => 1,
            ],
            [
                'key' => 'mercado_pago_webhook_secret',
                'value' => '',
                'type' => 'string',
                'description' => 'Chave secreta para validação de webhooks',
                'group' => 'general',
                'team_id' => 1,
            ],
        ];
        
        foreach ($configurations as $config) {
            SystemConfiguration::updateOrCreate(
                [
                    'team_id' => $teamId,
                    'key' => $config['key']
                ],
                [
                    'value' => $config['value'],
                    'type' => $config['type'],
                    'description' => $config['description'],
                    'group' => $config['group']
                ]
            );
            
            $this->command->line("   ✅ {$config['key']}: {$config['description']}");
        }
        
        $this->command->info('\n🎯 Configurações do Mercado Pago criadas com sucesso!');
        $this->command->warn('⚠️  Lembre-se de configurar as variáveis de ambiente no arquivo .env:');
        $this->command->line('   MERCADO_PAGO_ACCESS_TOKEN=seu_access_token_aqui');
        $this->command->line('   MERCADO_PAGO_PUBLIC_KEY=sua_public_key_aqui');
        $this->command->line('   MERCADO_PAGO_ENABLED=true');
        $this->command->line('   MERCADO_PAGO_SANDBOX=true');
        $this->command->line('   MERCADO_PAGO_WEBHOOK_SECRET=sua_chave_secreta_aqui');
    }
}