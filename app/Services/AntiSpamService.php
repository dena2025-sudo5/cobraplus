<?php

namespace App\Services;

use App\Models\NotificationHistory;
use App\Models\NotificationRule;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class AntiSpamService
{
    // Configurações de limite anti-spam
    private const MAX_MESSAGES_PER_RULE_PER_DAY = 3;
    private const MAX_TOTAL_MESSAGES_PER_DAY = 5;
    private const MIN_INTERVAL_BETWEEN_SAME_RULE_MINUTES = 60;
    private const MIN_INTERVAL_BETWEEN_ANY_MESSAGE_MINUTES = 10;

    /**
     * Verificar se é seguro enviar mensagem (anti-spam)
     */
    public static function canSendMessage(NotificationRule $rule, FinancialTransaction $transaction): bool
    {
        $customerId = $transaction->customer_id;
        $teamId = $rule->team_id;
        $ruleId = $rule->id;

        // 1. Verificar se já foi enviado para esta transação específica (frequency = once)
        if ($rule->frequency === 'once') {
            $alreadySentForTransaction = NotificationHistory::query()
                ->where('notification_rule_id', $ruleId)
                ->where('financial_transaction_id', $transaction->id)
                ->where('status', 'sent')
                ->exists();

            if ($alreadySentForTransaction) {
                security_log('❌ Anti-spam: Mensagem já enviada para esta transação (vitalício)', [
                    'rule_id' => $ruleId,
                    'transaction_id' => $transaction->id,
                    'customer_id' => $customerId
                ]);
                return false;
            }
        }

        // 2. LIMITE: Máximo de mensagens da mesma regra por cliente por dia
        $messagesFromRuleToday = NotificationHistory::query()
            ->where('notification_rule_id', $ruleId)
            ->where('customer_id', $customerId)
            ->where('status', 'sent')
            ->whereDate('sent_at', now()->toDateString())
            ->count();

        if ($messagesFromRuleToday >= self::MAX_MESSAGES_PER_RULE_PER_DAY) {
            Log::warning('❌ Anti-spam: Limite de mensagens da regra por dia atingido', [
                'rule_id' => $ruleId,
                'customer_id' => $customerId,
                'messages_sent_today' => $messagesFromRuleToday,
                'max_allowed' => self::MAX_MESSAGES_PER_RULE_PER_DAY
            ]);
            return false;
        }

        // 3. LIMITE: Máximo total de mensagens por cliente por dia (qualquer regra)
        $totalMessagesToday = NotificationHistory::query()
            ->where('customer_id', $customerId)
            ->where('team_id', $teamId)
            ->where('status', 'sent')
            ->whereDate('sent_at', now()->toDateString())
            ->count();

        if ($totalMessagesToday >= self::MAX_TOTAL_MESSAGES_PER_DAY) {
            Log::warning('❌ Anti-spam: Limite total de mensagens por dia atingido', [
                'customer_id' => $customerId,
                'team_id' => $teamId,
                'total_messages_today' => $totalMessagesToday,
                'max_allowed' => self::MAX_TOTAL_MESSAGES_PER_DAY
            ]);
            return false;
        }

        // 4. INTERVALO: Não permitir mesma regra em menos de X minutos
        $recentSameRule = NotificationHistory::query()
            ->where('notification_rule_id', $ruleId)
            ->where('customer_id', $customerId)
            ->where('status', 'sent')
            ->where('sent_at', '>', now()->subMinutes(self::MIN_INTERVAL_BETWEEN_SAME_RULE_MINUTES))
            ->exists();

        if ($recentSameRule) {
            security_log('❌ Anti-spam: Mensagem da mesma regra enviada recentemente', [
                'rule_id' => $ruleId,
                'customer_id' => $customerId,
                'min_interval_minutes' => self::MIN_INTERVAL_BETWEEN_SAME_RULE_MINUTES
            ]);
            return false;
        }

        // 5. INTERVALO: Não permitir qualquer mensagem em menos de X minutos
        $recentAnyMessage = NotificationHistory::query()
            ->where('customer_id', $customerId)
            ->where('team_id', $teamId)
            ->where('status', 'sent')
            ->where('sent_at', '>', now()->subMinutes(self::MIN_INTERVAL_BETWEEN_ANY_MESSAGE_MINUTES))
            ->exists();

        if ($recentAnyMessage) {
            security_log('❌ Anti-spam: Mensagem recente enviada (qualquer regra)', [
                'customer_id' => $customerId,
                'team_id' => $teamId,
                'min_interval_minutes' => self::MIN_INTERVAL_BETWEEN_ANY_MESSAGE_MINUTES
            ]);
            return false;
        }

        // 6. Verificar se cliente tem telefone válido
        if (empty($transaction->customer->phone)) {
            security_log('❌ Anti-spam: Cliente sem telefone válido', [
                'customer_id' => $customerId,
                'rule_id' => $ruleId
            ]);
            return false;
        }

        // ✅ Tudo OK - pode enviar
        security_log('✅ Anti-spam: Mensagem aprovada para envio', [
            'rule_id' => $ruleId,
            'customer_id' => $customerId,
            'transaction_id' => $transaction->id,
            'rule_name' => $rule->name
        ]);

        return true;
    }

    /**
     * Obter estatísticas anti-spam para um cliente
     */
    public static function getCustomerSpamStats(int $customerId, int $teamId): array
    {
        $today = now()->toDateString();

        return [
            'messages_sent_today' => NotificationHistory::query()
                ->where('customer_id', $customerId)
                ->where('team_id', $teamId)
                ->whereDate('sent_at', $today)
                ->count(),
            'max_allowed_per_day' => self::MAX_TOTAL_MESSAGES_PER_DAY,
            'last_message_sent' => NotificationHistory::query()
                ->where('customer_id', $customerId)
                ->where('team_id', $teamId)
                ->latest('sent_at')
                ->value('sent_at'),
            'can_send_now' => true // Será calculado dinamicamente
        ];
    }

    /**
     * Obter configurações anti-spam
     */
    public static function getConfiguration(): array
    {
        return [
            'max_messages_per_rule_per_day' => self::MAX_MESSAGES_PER_RULE_PER_DAY,
            'max_total_messages_per_day' => self::MAX_TOTAL_MESSAGES_PER_DAY,
            'min_interval_same_rule_minutes' => self::MIN_INTERVAL_BETWEEN_SAME_RULE_MINUTES,
            'min_interval_any_message_minutes' => self::MIN_INTERVAL_BETWEEN_ANY_MESSAGE_MINUTES,
        ];
    }
}