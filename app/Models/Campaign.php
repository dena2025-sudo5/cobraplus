<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    protected $fillable = [
        'team_id',
        'name',
        'description',
        'type',
        'trigger_type',
        'trigger_days',
        'trigger_time',
        'status',
        'target_filters',
        'send_to_overdue',
        'send_to_pending',
        'max_attempts',
        'interval_hours',
        'is_active'
    ];

    protected $casts = [
        'target_filters' => 'array',
        'send_to_overdue' => 'boolean',
        'send_to_pending' => 'boolean',
        'is_active' => 'boolean'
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

    public function templates(): HasMany
    {
        return $this->hasMany(CampaignTemplate::class);
    }

    public function executions(): HasMany
    {
        return $this->hasMany(CampaignExecution::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('status', 'ativa');
    }

    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    // Métodos auxiliares
    public function getNextExecutionTime()
    {
        $now = now();
        $todayAt = $now->copy()->setTimeFromTimeString($this->trigger_time);
        
        if ($now->gt($todayAt)) {
            return $now->addDay()->setTimeFromTimeString($this->trigger_time);
        }
        
        return $todayAt;
    }

    public function shouldExecuteForTransaction($financialTransaction)
    {
        if (!$this->is_active || $this->status !== 'ativa') {
            return false;
        }

        // Verificar tipo de transação
        if (!$this->send_to_pending && $financialTransaction->status === 'pending') {
            return false;
        }

        if (!$this->send_to_overdue && $financialTransaction->status === 'overdue') {
            return false;
        }

        return true;
    }
}
