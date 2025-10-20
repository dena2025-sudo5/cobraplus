<?php

namespace Database\Seeders;

use App\Models\SystemConfiguration;
use Illuminate\Database\Seeder;

class GoogleRecaptchaConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🔧 Configurando Google reCAPTCHA...');
        
        $teamId = 1;
        
        $configurations = [
            [
                'key' => 'google_recaptcha_enabled',
                'value' => false,
                'type' => 'boolean',
                'description' => 'Habilitar Google reCAPTCHA',
                'group' => 'google',
            ],
            [
                'key' => 'google_recaptcha_version',
                'value' => 'v3',
                'type' => 'string',
                'description' => 'Versão do reCAPTCHA (v2 ou v3)',
                'group' => 'google',
            ],
            [
                'key' => 'google_recaptcha_site_key',
                'value' => '',
                'type' => 'string',
                'description' => 'Chave do site (Site Key)',
                'group' => 'google',
            ],
            [
                'key' => 'google_recaptcha_secret_key',
                'value' => '',
                'type' => 'string',
                'description' => 'Chave secreta (Secret Key)',
                'group' => 'google',
            ],
        ];
        
        foreach ($configurations as $config) {
            SystemConfiguration::withoutGlobalScope(\App\Models\Scopes\TeamScope::class)->updateOrCreate(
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
        
        $this->command->info('🎯 Configurações do Google reCAPTCHA criadas com sucesso!');
    }
}
