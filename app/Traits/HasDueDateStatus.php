<?php

namespace App\Traits;

use Carbon\Carbon;

trait HasDueDateStatus
{
    /**
     * Calcula dias até o vencimento (negativo se já venceu)
     * 
     * @return int Dias até vencer (positivo = futuro, negativo = atrasado, 0 = hoje)
     */
    public function getDaysUntilDueAttribute(): int
    {
        if (!$this->due_date) {
            return 0;
        }

        return Carbon::today()->diffInDays($this->due_date, false);
    }

    /**
     * Calcula dias de atraso (sempre positivo ou zero)
     * 
     * @return int Dias de atraso (0 se não atrasado ou já pago)
     */
    public function getDaysOverdueAttribute(): int
    {
        if ($this->status === 'paid' || !$this->due_date) {
            return 0;
        }

        $daysUntilDue = $this->daysUntilDue;
        
        return $daysUntilDue < 0 ? abs($daysUntilDue) : 0;
    }

    /**
     * Verifica se a conta está em atraso
     * 
     * @return bool True se venceu e não está paga
     */
    public function getIsOverdueAttribute(): bool
    {
        if (!$this->due_date || $this->status === 'paid') {
            return false;
        }

        return Carbon::today()->isAfter($this->due_date);
    }

    /**
     * Verifica se vence hoje
     * 
     * @return bool True se vence hoje
     */
    public function getIsDueTodayAttribute(): bool
    {
        if (!$this->due_date) {
            return false;
        }

        return Carbon::today()->isSameDay($this->due_date);
    }

    /**
     * Verifica se vence nos próximos N dias ou venceu há N dias
     * 
     * @param int $days Número de dias para verificar (positivo = futuro, negativo = passado)
     * @return bool True se vence/venceu nos N dias especificados
     */
    public function isDueInDays(int $days): bool
    {
        if (!$this->due_date || $this->status === 'paid') {
            return false;
        }

        $daysUntilDue = $this->daysUntilDue;
        
        // Se $days é positivo, verifica futuro (vence nos próximos N dias)
        if ($days >= 0) {
            return $daysUntilDue >= 0 && $daysUntilDue <= $days;
        }
        
        // Se $days é negativo, verifica passado (venceu há exatamente |N| dias)
        return $daysUntilDue === $days;
    }
}
