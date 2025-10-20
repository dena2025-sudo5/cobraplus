<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DefaultNotificationTemplatesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultTemplates = [
            [
                'name' => 'Lembrete 5 dias antes do vencimento',
                'trigger_type' => 'before_due',
                'days_offset' => 5,
                'template_category' => 'lembrete',
                'template_description' => 'Lembrete amigável enviado 5 dias antes do vencimento para avisar o cliente',
                'message_template' => "Olá {{nome}}! 📅\n\nLembramos que o pagamento de R$ {{valor}} referente a {{produto}} vence em {{vencimento}}.\n\nPara manter seus serviços em dia, não esqueça de efetuar o pagamento até a data de vencimento.\n\nObrigado pela preferência!\n\nAtenciosamente,\n{{empresa}}",
                'frequency' => 'once',
                'is_system_template' => true,
                'is_active' => false,
                'sort_order' => 1
            ],
            [
                'name' => 'Lembrete 3 dias antes do vencimento',
                'trigger_type' => 'before_due',
                'days_offset' => 3,
                'template_category' => 'lembrete',
                'template_description' => 'Lembrete mais urgente enviado 3 dias antes do vencimento',
                'message_template' => "Olá {{nome}}! ⏰\n\n*LEMBRETE IMPORTANTE*\n\nO pagamento de R$ {{valor}} referente a {{produto}} vence em apenas 3 dias ({{vencimento}}).\n\nPara evitar qualquer inconveniente, efetue o pagamento o quanto antes.\n\nDúvidas? Entre em contato conosco!\n\nAtenciosamente,\n{{empresa}}",
                'frequency' => 'once',
                'is_system_template' => true,
                'is_active' => false,
                'sort_order' => 2
            ],
            [
                'name' => 'Aviso no dia do vencimento',
                'trigger_type' => 'on_due',
                'days_offset' => 0,
                'template_category' => 'cobranca',
                'template_description' => 'Aviso enviado no dia exato do vencimento',
                'message_template' => "Olá {{nome}}! 📋\n\n*VENCIMENTO HOJE*\n\nO pagamento de R$ {{valor}} referente a {{produto}} vence HOJE ({{vencimento}}).\n\nPara manter seus serviços ativos, efetue o pagamento até o final do dia.\n\nObrigado!\n\nAtenciosamente,\n{{empresa}}",
                'frequency' => 'once',
                'is_system_template' => true,
                'is_active' => false,
                'sort_order' => 3
            ],
            [
                'name' => 'Cobrança 2 dias após vencimento',
                'trigger_type' => 'after_due',
                'days_offset' => 2,
                'template_category' => 'cobranca',
                'template_description' => 'Primeira cobrança após vencimento, tom amigável mas firme',
                'message_template' => "Olá {{nome}}! ⚠️\n\n*PAGAMENTO EM ATRASO*\n\nIdentificamos que o pagamento de R$ {{valor}} referente a {{produto}} venceu em {{vencimento}} ({{dias_atraso}} dias atrás).\n\nPara evitar juros e manter seus serviços ativos, efetue o pagamento o quanto antes.\n\nDúvidas? Entre em contato conosco!\n\nAtenciosamente,\n{{empresa}}",
                'frequency' => 'once',
                'is_system_template' => true,
                'is_active' => false,
                'sort_order' => 4
            ],
            [
                'name' => 'Cobrança 7 dias após vencimento',
                'trigger_type' => 'after_due',
                'days_offset' => 7,
                'template_category' => 'cobranca',
                'template_description' => 'Segunda cobrança após vencimento, tom mais firme',
                'message_template' => "Olá {{nome}}! 🚨\n\n*PAGAMENTO VENCIDO - 2ª NOTIFICAÇÃO*\n\nO pagamento de R$ {{valor}} referente a {{produto}} está vencido há {{dias_atraso}} dias (vencimento: {{vencimento}}).\n\n*É URGENTE* que você regularize esta situação para evitar:\n• Suspensão dos serviços\n• Inclusão em órgãos de proteção\n• Cobrança de juros e multa\n\nEfetue o pagamento HOJE mesmo!\n\nAtenciosamente,\n{{empresa}}",
                'frequency' => 'once',
                'is_system_template' => true,
                'is_active' => false,
                'sort_order' => 5
            ],
            [
                'name' => 'Confirmação de pagamento recebido',
                'trigger_type' => 'on_due', // Será usado diferente, para confirmações
                'days_offset' => 0,
                'template_category' => 'confirmacao',
                'template_description' => 'Mensagem automática de confirmação quando pagamento é marcado como pago',
                'message_template' => "Olá {{nome}}! ✅\n\n🎉 *PAGAMENTO CONFIRMADO!*\n\nRecebemos com sucesso o pagamento de R$ {{valor}} referente a {{produto}}.\n\n📋 *Detalhes:*\n• Vencimento: {{vencimento}}\n• Status: ✅ PAGO\n• Data do pagamento: hoje\n\nObrigado pela pontualidade! Seus serviços continuam ativos.\n\nAtenciosamente,\n{{empresa}} 💙",
                'frequency' => 'once',
                'is_system_template' => true,
                'is_active' => false,
                'sort_order' => 6
            ]
        ];

        foreach ($defaultTemplates as $template) {
            $existing = \App\Models\NotificationRule::where('name', $template['name'])
                ->where('team_id', 1)
                ->first();
                
            if (!$existing) {
                \App\Models\NotificationRule::create(array_merge($template, [
                    'team_id' => 1,
                    'target_conditions' => null
                ]));
            }
        }
    }
}
