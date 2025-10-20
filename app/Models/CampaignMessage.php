<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignMessage extends Model
{
    protected $fillable = [
        'team_id',
        'campaign_id',
        'customer_id',
        'campaign_execution_id',
        'phone_number',
        'message_content',
        'message_type',
        'media_url',
        'whatsapp_message_id',
        'status',
        'whatsapp_response',
        'sent_at',
        'delivered_at',
        'read_at',
        'error_message'
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
        'whatsapp_response' => 'array'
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

    public function execution(): BelongsTo
    {
        return $this->belongsTo(CampaignExecution::class, 'campaign_execution_id');
    }

    // Scopes
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    public function scopeSent($query)
    {
        return $query->where('status', 'enviada');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'falhada');
    }

    // Métodos auxiliares
    public function markAsDelivered()
    {
        $this->update([
            'status' => 'entregue',
            'delivered_at' => now()
        ]);
    }

    public function markAsRead()
    {
        $this->update([
            'status' => 'lida',
            'read_at' => now()
        ]);
    }
}