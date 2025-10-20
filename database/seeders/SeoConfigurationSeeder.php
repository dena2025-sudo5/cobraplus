<?php

namespace Database\Seeders;

use App\Models\SystemConfiguration;
use Illuminate\Database\Seeder;

class SeoConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🔍 Configurando SEO completo...');
        
        $teamId = 1; // Super Admin global
        
        $configurations = [
            // Meta Tags Básicas
            [
                'key' => 'seo_app_name',
                'value' => 'CobraPLus',
                'type' => 'string',
                'description' => 'Nome da aplicação para SEO',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_description',
                'value' => 'Sistema completo de gestão de cobranças com notificações automáticas via WhatsApp. Reduza a inadimplência em até 70% com lembretes inteligentes, integração PIX e cartão via Mercado Pago. Plataforma multi-tenant para empresas de todos os tamanhos.',
                'type' => 'text',
                'description' => 'Meta description (150-160 caracteres)',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_keywords',
                'value' => json_encode([
                    'sistema de cobrança',
                    'gestão de inadimplência',
                    'cobrança whatsapp',
                    'notificação automática',
                    'pix mercado pago',
                    'controle financeiro',
                    'gestão clientes',
                    'reduzir inadimplência',
                    'software cobrança',
                    'saas cobrança brasil'
                ]),
                'type' => 'json',
                'description' => 'Keywords relevantes para SEO',
                'group' => 'seo',
            ],
            
            // Open Graph Tags
            [
                'key' => 'seo_og_title',
                'value' => 'CobraPLus - Reduza Inadimplência em 70% com WhatsApp',
                'type' => 'string',
                'description' => 'Open Graph Title (55-60 caracteres)',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_og_description',
                'value' => 'Gerencie cobranças, envie lembretes automáticos pelo WhatsApp e aceite pagamentos via PIX e cartão. Plataforma completa para reduzir inadimplência.',
                'type' => 'text',
                'description' => 'Open Graph Description',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_og_image',
                'value' => 'og-image.png',
                'type' => 'string',
                'description' => 'Open Graph Image Path (1200x630px)',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_og_site_name',
                'value' => 'CobraPLus',
                'type' => 'string',
                'description' => 'Nome do site para Open Graph',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_og_locale',
                'value' => 'pt_BR',
                'type' => 'string',
                'description' => 'Locale para Open Graph',
                'group' => 'seo',
            ],
            
            // Twitter Card Tags
            [
                'key' => 'seo_twitter_card',
                'value' => 'summary_large_image',
                'type' => 'string',
                'description' => 'Tipo do Twitter Card (summary ou summary_large_image)',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_twitter_title',
                'value' => 'CobraPLus - Sistema de Gestão de Cobranças',
                'type' => 'string',
                'description' => 'Twitter Card Title',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_twitter_description',
                'value' => 'Reduza inadimplência com notificações WhatsApp, PIX e cartão integrados. Sistema completo para gestão financeira.',
                'type' => 'text',
                'description' => 'Twitter Card Description',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_twitter_image',
                'value' => 'og-image.png',
                'type' => 'string',
                'description' => 'Twitter Card Image Path',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_twitter_site',
                'value' => '@cobraplus',
                'type' => 'string',
                'description' => 'Twitter username do site (opcional)',
                'group' => 'seo',
            ],
            
            // Branding
            [
                'key' => 'seo_favicon_path',
                'value' => '',
                'type' => 'string',
                'description' => 'Caminho do favicon customizado',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_logo_path',
                'value' => '',
                'type' => 'string',
                'description' => 'Caminho do logo para Schema.org',
                'group' => 'seo',
            ],
            
            // Schema.org
            [
                'key' => 'seo_schema_company_name',
                'value' => 'CobraPLus',
                'type' => 'string',
                'description' => 'Nome da empresa para Schema.org',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_schema_company_url',
                'value' => '',
                'type' => 'string',
                'description' => 'URL da empresa',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_schema_rating_value',
                'value' => '4.8',
                'type' => 'string',
                'description' => 'Avaliação média (1-5)',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_schema_rating_count',
                'value' => '150',
                'type' => 'string',
                'description' => 'Número de avaliações',
                'group' => 'seo',
            ],
            
            // Robots & Indexação
            [
                'key' => 'seo_robots',
                'value' => 'index, follow',
                'type' => 'string',
                'description' => 'Diretiva robots (index/noindex, follow/nofollow)',
                'group' => 'seo',
            ],
            [
                'key' => 'seo_googlebot',
                'value' => 'index, follow',
                'type' => 'string',
                'description' => 'Diretiva específica para Googlebot',
                'group' => 'seo',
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
            
            $displayValue = is_string($config['value']) && strlen($config['value']) > 50 
                ? substr($config['value'], 0, 50) . '...' 
                : (is_string($config['value']) ? $config['value'] : '[JSON]');
                
            $this->command->line("   ✅ {$config['key']}: {$displayValue}");
        }
        
        $this->command->info('🎯 Configurações de SEO criadas com sucesso!');
        $this->command->line('');
        $this->command->warn('⚠️  IMPORTANTE: Configure uma imagem OG de 1200x630px em /admin/settings');
    }
}
