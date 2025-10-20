<?php

namespace App\Services;

class CampaignBusinessRules
{
    public const TRIGGER_DAYS_MIN = -30;
    public const TRIGGER_DAYS_MAX = 30;
    
    public const MAX_ATTEMPTS_MIN = 1;
    public const MAX_ATTEMPTS_MAX = 10;
    
    public const INTERVAL_HOURS_MIN = 1;
    public const INTERVAL_HOURS_MAX = 168;
    
    public const VALID_TRIGGER_TYPES = ['manual', 'vencimento', 'atraso', 'agendado'];
    public const VALID_CAMPAIGN_TYPES = ['cobranca', 'lembrete', 'marketing', 'follow_up'];
    public const VALID_MESSAGE_TYPES = ['text', 'media'];
    
    public static function getTriggerDaysDescription(int $days): string
    {
        if ($days < 0) {
            return abs($days) . ' dias ANTES do vencimento';
        } elseif ($days > 0) {
            return $days . ' dias APÓS o vencimento';
        }
        return 'No dia do vencimento';
    }
    
    public static function requiresTemplate(int $attemptNumber, int $maxAttempts): bool
    {
        return $attemptNumber >= 1 && $attemptNumber <= $maxAttempts;
    }
    
    public static function canActivateCampaign(array $conditions): array
    {
        $errors = [];
        
        $templateCount = $conditions['template_count'] ?? 0;
        $maxAttempts = $conditions['max_attempts'] ?? 1;
        
        if ($templateCount === 0) {
            $errors[] = 'Campanha precisa ter pelo menos um template';
        } elseif ($templateCount < $maxAttempts) {
            $errors[] = "Campanha configurada para {$maxAttempts} tentativas mas tem apenas {$templateCount} template(s). Adicione " . ($maxAttempts - $templateCount) . " template(s) ou reduza o número de tentativas";
        }
        
        $attemptNumbersCovered = $conditions['attempt_numbers_covered'] ?? [];
        if (!empty($attemptNumbersCovered)) {
            $missingAttempts = [];
            for ($i = 1; $i <= $maxAttempts; $i++) {
                if (!in_array($i, $attemptNumbersCovered)) {
                    $missingAttempts[] = $i;
                }
            }
            if (!empty($missingAttempts)) {
                $errors[] = 'Faltam templates para as tentativas: ' . implode(', ', $missingAttempts);
            }
        }
        
        if (empty($conditions['whatsapp_connected'])) {
            $errors[] = 'WhatsApp precisa estar conectado';
        }
        
        if (empty($conditions['has_quota'])) {
            $errors[] = 'Quota de mensagens insuficiente';
        }
        
        if (!empty($conditions['trigger_type']) && $conditions['trigger_type'] !== 'manual') {
            if (empty($conditions['has_eligible_transactions'])) {
                $errors[] = 'Não há transações elegíveis para esta campanha';
            }
        }
        
        return [
            'can_activate' => empty($errors),
            'errors' => $errors
        ];
    }
    
    public static function validateTemplateCoverage(int $maxAttempts, array $templates): array
    {
        $errors = [];
        $attemptNumbers = array_column($templates, 'attempt_number');
        $validAttemptNumbers = [];
        $invalidAttemptNumbers = [];
        
        if (count($templates) === 0) {
            return [
                'valid' => false,
                'errors' => ['Nenhum template fornecido']
            ];
        }
        
        foreach ($attemptNumbers as $attemptNumber) {
            if ($attemptNumber < 1) {
                $invalidAttemptNumbers[] = $attemptNumber;
                $errors[] = "Número de tentativa inválido: {$attemptNumber} (deve ser >= 1)";
            } elseif ($attemptNumber > $maxAttempts) {
                $invalidAttemptNumbers[] = $attemptNumber;
                $errors[] = "Número de tentativa {$attemptNumber} excede o máximo configurado ({$maxAttempts})";
            } else {
                $validAttemptNumbers[] = $attemptNumber;
            }
        }
        
        if (count($validAttemptNumbers) < $maxAttempts) {
            $errors[] = "Necessário {$maxAttempts} template(s) válido(s), fornecido apenas " . count($validAttemptNumbers);
        }
        
        for ($i = 1; $i <= $maxAttempts; $i++) {
            if (!in_array($i, $validAttemptNumbers)) {
                $errors[] = "Falta template para tentativa #{$i}";
            }
        }
        
        $duplicates = array_diff_assoc($validAttemptNumbers, array_unique($validAttemptNumbers));
        if (!empty($duplicates)) {
            $errors[] = 'Números de tentativa duplicados: ' . implode(', ', array_unique($duplicates));
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'attempt_numbers_covered' => array_unique($validAttemptNumbers),
            'invalid_attempt_numbers' => array_unique($invalidAttemptNumbers)
        ];
    }
    
    public static function getNextExecutionTime(string $triggerType, string $triggerTime, ?int $triggerDays = null): ?\DateTime
    {
        $now = new \DateTime();
        
        switch ($triggerType) {
            case 'manual':
                return null;
                
            case 'agendado':
                $next = clone $now;
                list($hour, $minute) = explode(':', $triggerTime);
                $next->setTime((int)$hour, (int)$minute);
                
                if ($next <= $now) {
                    $next->modify('+1 day');
                }
                return $next;
                
            case 'vencimento':
            case 'atraso':
                return null;
                
            default:
                return null;
        }
    }
    
    public static function validateQuotaForExecution(int $contactsCount, int $availableQuota): array
    {
        if ($availableQuota === -1) {
            return ['sufficient' => true, 'message' => 'Quota ilimitada'];
        }
        
        if ($contactsCount > $availableQuota) {
            return [
                'sufficient' => false,
                'message' => "Quota insuficiente. Necessário: {$contactsCount}, Disponível: {$availableQuota}"
            ];
        }
        
        return [
            'sufficient' => true,
            'message' => "Quota suficiente ({$availableQuota} disponível)"
        ];
    }
}
