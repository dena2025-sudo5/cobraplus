<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Verificar se existe pelo menos um team antes de inserir configurações
        $teamExists = DB::table('teams')->exists();
        
        if (!$teamExists) {
            // Se não existir nenhum team, não inserir as configurações
            // Elas serão inseridas quando o primeiro team for criado
            return;
        }
        
        $teamId = DB::table('teams')->first()->id; // Usar o primeiro team disponível
        
        $defaultConfigurations = [
            // SEO e Branding Global
            [
                'team_id' => $teamId,
                'key' => 'seo_app_name',
                'value' => 'CobraPLus',
                'type' => 'string',
                'description' => 'Nome da aplicação exibido em todo o sistema',
                'group' => 'seo',
            ],
            [
                'team_id' => $teamId,
                'key' => 'seo_description',
                'value' => 'Sistema completo de cobrança e notificações via WhatsApp. Automatize suas cobranças e melhore a recuperação de créditos.',
                'type' => 'string',
                'description' => 'Descrição da aplicação para SEO',
                'group' => 'seo',
            ],
            [
                'team_id' => $teamId,
                'key' => 'seo_keywords',
                'value' => 'cobrança, whatsapp, notificações, automação, recuperação de crédito, gestão financeira',
                'type' => 'string',
                'description' => 'Palavras-chave para SEO',
                'group' => 'seo',
            ],
            [
                'team_id' => $teamId,
                'key' => 'seo_author',
                'value' => 'CobraPLus',
                'type' => 'string',
                'description' => 'Autor da aplicação',
                'group' => 'seo',
            ],
            [
                'team_id' => $teamId,
                'key' => 'seo_og_title',
                'value' => 'CobraPLus - Sistema de Cobrança e Notificações WhatsApp',
                'type' => 'string',
                'description' => 'Título para Open Graph (redes sociais)',
                'group' => 'seo',
            ],
            [
                'team_id' => $teamId,
                'key' => 'seo_og_description',
                'value' => 'Automatize suas cobranças e notificações via WhatsApp com o CobraPLus. Melhore sua recuperação de créditos com inteligência.',
                'type' => 'string',
                'description' => 'Descrição para Open Graph (redes sociais)',
                'group' => 'seo',
            ],
            [
                'team_id' => $teamId,
                'key' => 'seo_og_type',
                'value' => 'website',
                'type' => 'string',
                'description' => 'Tipo de conteúdo Open Graph',
                'group' => 'seo',
            ],
            [
                'team_id' => $teamId,
                'key' => 'seo_twitter_card',
                'value' => 'summary_large_image',
                'type' => 'string',
                'description' => 'Tipo de card do Twitter',
                'group' => 'seo',
            ],
            [
                'team_id' => $teamId,
                'key' => 'seo_twitter_title',
                'value' => 'CobraPLus - Sistema de Cobrança e Notificações',
                'type' => 'string',
                'description' => 'Título para Twitter Card',
                'group' => 'seo',
            ],
            [
                'team_id' => $teamId,
                'key' => 'seo_twitter_description',
                'value' => 'Automatize cobranças e notificações via WhatsApp. Sistema completo para gestão financeira.',
                'type' => 'string',
                'description' => 'Descrição para Twitter Card',
                'group' => 'seo',
            ],
        ];

        foreach ($defaultConfigurations as $config) {
            // Verifica se a configuração já existe antes de inserir
            $exists = DB::table('system_configurations')
                ->where('team_id', $config['team_id'])
                ->where('key', $config['key'])
                ->exists();

            if (!$exists) {
                DB::table('system_configurations')->insert(array_merge($config, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    public function down(): void
    {
        $teamId = 1;
        
        $keys = [
            'seo_app_name',
            'seo_description',
            'seo_keywords',
            'seo_author',
            'seo_og_title',
            'seo_og_description',
            'seo_og_type',
            'seo_twitter_card',
            'seo_twitter_title',
            'seo_twitter_description',
        ];

        DB::table('system_configurations')
            ->where('team_id', $teamId)
            ->whereIn('key', $keys)
            ->delete();
    }
};
