<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'notification_rule_id',
        'customer_id',
        'financial_transaction_id',
        'message_sent',
        'phone',
        'status',
        'error_message',
        'whatsapp_response',
        'sent_at'
    ];

    protected $casts = [
        'whatsapp_response' => 'array',
        'sent_at' => 'datetime'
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

    public function notificationRule(): BelongsTo
    {
        return $this->belongsTo(NotificationRule::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function financialTransaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class);
    }

    // Métodos auxiliares
    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'sent' => 'bg-blue-100 text-blue-800',
            'delivered' => 'bg-green-100 text-green-800',
            'read' => 'bg-emerald-100 text-emerald-800',
            'failed' => 'bg-red-100 text-red-800',
            default => 'bg-gray-100 text-gray-800'
        };
    }

    public function getStatusTextAttribute(): string
    {
        return match($this->status) {
            'sent' => 'Enviado',
            'delivered' => 'Entregue',
            'read' => 'Lido',
            'failed' => 'Falhou',
            default => 'Desconhecido'
        };
    }

    // Scopes
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('sent_at', 'desc');
    }
}