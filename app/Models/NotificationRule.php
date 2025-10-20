<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class NotificationRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'name',
        'trigger_type',
        'days_offset',
        'message_template',
        'template_category',
        'template_description',
        'is_system_template',
        'template_variables',
        'sort_order',
        'is_active',
        'frequency',
        'scheduled_time',
        'target_conditions'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_system_template' => 'boolean',
        'target_conditions' => 'array',
        'template_variables' => 'array',
        'days_offset' => 'integer',
        'sort_order' => 'integer',
        'scheduled_time' => 'string'
    ];

    /**
     * Boot method para aplicar Global Scope
     */
    protected static function boot()
    {
        parent::boot();
        
        // Aplicar Global Scope para garantir isolamento entre teams
        static::addGlobalScope(new \App\Models\Scopes\TeamScope());
    }

    // Relacionamentos
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(NotificationHistory::class);
    }

    // Métodos auxiliares
    public function getTriggerDescriptionAttribute(): string
    {
        return match($this->trigger_type) {
            'before_due' => $this->days_offset . ' dias antes do vencimento',
            'on_due' => 'No dia do vencimento',
            'after_due' => $this->days_offset . ' dias após o vencimento',
            default => 'Não definido'
        };
    }

    public function getScheduledTimeAttribute($value)
    {
        if (!$value) {
            return null;
        }
        return substr($value, 0, 5);
    }

    public function replaceVariables(Customer $customer, FinancialTransaction $transaction): string
    {
        // Converter due_date string para Carbon (devido ao cast DateOnlyString)
        $dueDate = $transaction->due_date ? Carbon::parse($transaction->due_date) : now();
        
        // Calcular dias de atraso corretamente
        $diasAtraso = $dueDate->isPast() 
            ? (int) $dueDate->diffInDays(now()) 
            : 0;

        $replacements = [
            '{{nome}}' => $customer->name,
            '{{vencimento}}' => $dueDate->format('d/m/Y'),
            '{{valor}}' => 'R$ ' . number_format($transaction->amount, 2, ',', '.'),
            '{{produto}}' => $transaction->product->name ?? 'Serviço',
            '{{empresa}}' => \App\Models\SystemConfiguration::getForTeam($customer->team_id, 'company_name', 'CobraPLus'),
            '{{telefone}}' => $customer->phone,
            '{{dias_atraso}}' => $diasAtraso
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $this->message_template);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }
}