<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\CampaignTemplate;
use App\Models\Team;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CampaignSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $team = Team::first();
        
        if (!$team) {
            $this->command->warn('Nenhuma equipe encontrada. Execute o TeamSeeder primeiro.');
            return;
        }

        // Campanha 1: Lembrete de Vencimento
        $campaign1 = Campaign::create([
            'team_id' => $team->id,
            'name' => 'Lembrete de Vencimento - 3 dias antes',
            'description' => 'Envia lembrete automático 3 dias antes do vencimento das mensalidades',
            'type' => 'lembrete',
            'trigger_type' => 'vencimento',
            'trigger_days' => -3,
            'trigger_time' => '09:00:00',
            'status' => 'ativa',
            'send_to_overdue' => false,
            'send_to_pending' => true,
            'max_attempts' => 1,
            'interval_hours' => 24,
            'is_active' => true
        ]);

        CampaignTemplate::create([
            'team_id' => $team->id,
            'campaign_id' => $campaign1->id,
            'name' => 'Lembrete Amigável',
            'message' => "Olá {{primeiro_nome}}! 👋\n\nEste é um lembrete amigável de que sua mensalidade de {{valor}} vence em 3 dias ({{vencimento}}).\n\nPara evitar inconvenientes, efetue o pagamento com antecedência.\n\nQualquer dúvida, estamos à disposição!\n\nEquipe {{empresa}}",
            'message_type' => 'text',
            'attempt_number' => 1,
            'is_default' => true
        ]);

        // Campanha 2: Cobrança no Vencimento
        $campaign2 = Campaign::create([
            'team_id' => $team->id,
            'name' => 'Cobrança no Dia do Vencimento',
            'description' => 'Envia cobrança no dia exato do vencimento da mensalidade',
            'type' => 'cobranca',
            'trigger_type' => 'vencimento',
            'trigger_days' => 0,
            'trigger_time' => '08:00:00',
            'status' => 'ativa',
            'send_to_overdue' => false,
            'send_to_pending' => true,
            'max_attempts' => 1,
            'interval_hours' => 24,
            'is_active' => true
        ]);

        CampaignTemplate::create([
            'team_id' => $team->id,
            'campaign_id' => $campaign2->id,
            'name' => 'Cobrança Vencimento',
            'message' => "Olá {{nome}}!\n\nSua mensalidade de {{valor}} vence hoje ({{vencimento}}).\n\n📋 Detalhes:\n• Valor: {{valor}}\n• Descrição: {{descricao}}\n• Vencimento: {{vencimento}}\n\nRealize o pagamento para manter seus serviços ativos.\n\nAtenciosamente,\n{{empresa}}",
            'message_type' => 'text',
            'attempt_number' => 1,
            'is_default' => true
        ]);

        // Campanha 3: Cobrança Escalonada (Atraso)
        $campaign3 = Campaign::create([
            'team_id' => $team->id,
            'name' => 'Cobrança Escalonada - Atraso',
            'description' => 'Campanha de cobrança com múltiplas tentativas para contas em atraso',
            'type' => 'cobranca',
            'trigger_type' => 'atraso',
            'trigger_days' => 3,
            'trigger_time' => '14:00:00',
            'status' => 'ativa',
            'send_to_overdue' => true,
            'send_to_pending' => false,
            'max_attempts' => 3,
            'interval_hours' => 72, // 3 dias
            'is_active' => true
        ]);

        // Template 1ª tentativa (3 dias de atraso)
        CampaignTemplate::create([
            'team_id' => $team->id,
            'campaign_id' => $campaign3->id,
            'name' => 'Primeira Cobrança de Atraso',
            'message' => "Olá {{nome}},\n\nNotamos que sua mensalidade de {{valor}} está em atraso há {{dias_atraso}} dias.\n\n⚠️ **PAGAMENTO EM ATRASO**\n• Valor: {{valor}}\n• Vencimento: {{vencimento}}\n• Dias em atraso: {{dias_atraso}}\n\nPor favor, regularize sua situação o quanto antes para evitar a suspensão dos serviços.\n\n{{empresa}}",
            'message_type' => 'text',
            'attempt_number' => 1,
            'is_default' => true
        ]);

        // Template 2ª tentativa (6 dias de atraso)
        CampaignTemplate::create([
            'team_id' => $team->id,
            'campaign_id' => $campaign3->id,
            'name' => 'Segunda Cobrança de Atraso',
            'message' => "{{nome}}, este é nosso SEGUNDO AVISO!\n\n🚨 **URGENTE - PAGAMENTO PENDENTE**\n\nSua mensalidade de {{valor}} está em atraso há {{dias_atraso}} dias.\n\nSem a regularização imediata, seus serviços serão suspensos em 24 horas.\n\nEvite transtornos - efetue o pagamento hoje mesmo!\n\nContato: {{telefone}}\n{{empresa}}",
            'message_type' => 'text',
            'attempt_number' => 2,
            'is_default' => false
        ]);

        // Template 3ª tentativa (9 dias de atraso)
        CampaignTemplate::create([
            'team_id' => $team->id,
            'campaign_id' => $campaign3->id,
            'name' => 'Última Tentativa de Cobrança',
            'message' => "{{nome}}, este é nosso ÚLTIMO AVISO!\n\n🔴 **SERVIÇOS SUSPENSOS EM 24H**\n\nApós {{dias_atraso}} dias de atraso, sua mensalidade de {{valor}} ainda não foi paga.\n\nSeus serviços serão SUSPENSOS AUTOMATICAMENTE em 24 horas se o pagamento não for efetuado.\n\nNão perca mais tempo - quite sua pendência AGORA!\n\nUltima chance: {{telefone}}\n{{empresa}}",
            'message_type' => 'text',
            'attempt_number' => 3,
            'is_default' => false
        ]);

        // Campanha 4: Follow-up Pós-Pagamento
        $campaign4 = Campaign::create([
            'team_id' => $team->id,
            'name' => 'Follow-up Pós-Pagamento',
            'description' => 'Agradecimento e follow-up após recebimento de pagamentos',
            'type' => 'follow_up',
            'trigger_type' => 'manual',
            'trigger_days' => null,
            'trigger_time' => '10:00:00',
            'status' => 'pausada',
            'send_to_overdue' => false,
            'send_to_pending' => false,
            'max_attempts' => 1,
            'interval_hours' => 24,
            'is_active' => false
        ]);

        CampaignTemplate::create([
            'team_id' => $team->id,
            'campaign_id' => $campaign4->id,
            'name' => 'Agradecimento',
            'message' => "Olá {{primeiro_nome}}! 😊\n\nObrigado por manter sua mensalidade em dia!\n\nConfirmamos o recebimento do pagamento de {{valor}} referente à {{descricao}}.\n\nContinuamos trabalhando para oferecer o melhor serviço para você.\n\nValorizamos sua confiança!\n\n{{empresa}} ❤️",
            'message_type' => 'text',
            'attempt_number' => 1,
            'is_default' => true
        ]);

        $this->command->info('✅ Campanhas de exemplo criadas com sucesso!');
        $this->command->line('');
        $this->command->line('📊 Resumo das campanhas criadas:');
        $this->command->line('1. Lembrete de Vencimento (3 dias antes) - ATIVA');
        $this->command->line('2. Cobrança no Dia do Vencimento - ATIVA');
        $this->command->line('3. Cobrança Escalonada (3 tentativas) - ATIVA');
        $this->command->line('4. Follow-up Pós-Pagamento - PAUSADA');
        $this->command->line('');
        $this->command->warn('⚠️ Lembre-se de configurar a WhatsApp Evolution API nas configurações do sistema para as campanhas funcionarem!');
    }
}
