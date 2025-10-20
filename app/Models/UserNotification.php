<?php

namespace App\Models;

use App\Models\Scopes\TeamScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class UserNotification extends Model
{
    protected $fillable = [
        'user_id',
        'team_id', 
        'notification_id',
        'type',
        'title',
        'message',
        'data',
        'read',
        'read_at',
        'dismissed_at'
    ];

    protected $casts = [
        'data' => 'array',
        'read' => 'boolean',
        'read_at' => 'datetime',
        'dismissed_at' => 'datetime'
    ];

    /**
     * Boot do modelo - aplicar Global Scope de tenant isolation
     */
    protected static function boot()
    {
        parent::boot();

        // Aplicar Global Scope para garantir isolamento entre teams
        static::addGlobalScope(new TeamScope());

        // Event listener para logging de exclusões (auditoria)
        static::deleting(function ($notification) {
            Log::info('UserNotification being deleted', [
                'notification_id' => $notification->id,
                'user_id' => $notification->user_id,
                'team_id' => $notification->team_id,
                'type' => $notification->type,
                'title' => $notification->title,
                'deleted_by' => auth()->id(),
                'deleted_at' => now()->toDateTimeString()
            ]);
        });

        // Event listener para validação antes de salvar
        static::creating(function ($notification) {
            // Garantir que team_id seja sempre preenchido
            if (!$notification->team_id && auth()->check() && auth()->user()->currentTeam) {
                $notification->team_id = auth()->user()->currentTeam->id;
            }
        });
    }

    /**
     * Relação com usuário
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relação com team
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Marcar como lida
     */
    public function markAsRead(): void
    {
        $this->update([
            'read' => true,
            'read_at' => now()
        ]);
    }

    /**
     * Scopes
     */
    public function scopeUnread($query)
    {
        return $query->where('read', false);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    /**
     * Desabilitar Global Scope quando necessário (uso administrativo)
     */
    public function scopeWithoutTeamScope($query)
    {
        return $query->withoutGlobalScope(TeamScope::class);
    }
}

