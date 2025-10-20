<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignExecution extends Model
{
    protected $fillable = [
        'team_id',
        'user_id',
        'campaign_id',
        'customer_id',
        'financial_transaction_id',
        'campaign_name',
        'message_type',
        'message_template',
        'media_path',
        'scheduled_at',
        'executed_at',
        'started_at',
        'finished_at',
        'status',
        'attempt_number',
        'total_contacts',
        'total_messages',
        'messages_sent',
        'messages_failed',
        'pending_count',
        'success_count',
        'failed_count',
        'delay_between_messages',
        'max_retries',
        'progress_percentage',
        'filters_applied',
        'execution_type',
        'error_message',
        'execution_data'
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'executed_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'filters_applied' => 'array',
        'execution_data' => 'array'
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

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function financialTransaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CampaignContact::class, 'campaign_execution_id');
    }

    // Scopes
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    // Métodos auxiliares
    public function markAsExecuted()
    {
        $this->update([
            'status' => 'executada',
            'executed_at' => now()
        ]);
    }

    public function markAsFailed($errorMessage = null)
    {
        $this->update([
            'status' => 'falhada',
            'executed_at' => now(),
            'error_message' => $errorMessage
        ]);
    }
}