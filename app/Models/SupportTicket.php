<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class SupportTicket extends Model
{
    public const CHANNEL_INTERNAL = 'internal';
    public const CHANNEL_EXTERNAL = 'external';
    public const DEFAULT_CHANNEL_TYPE = self::CHANNEL_EXTERNAL;

    protected $fillable = [
        'team_id',
        'channel_type',
        'requester_team_id',
        'is_external_support',
        'category_id',
        'subject',
        'description',
        'status',
        'priority',
        'opened_by_user_id',
        'assigned_to_user_id',
        'first_response_at',
        'resolved_at',
        'closed_at',
        'last_activity_at',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_external_support' => 'boolean',
        'first_response_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::addGlobalScope('team_scope_conditional', function (Builder $builder) {
            $teamId = \App\Services\TenantContext::getCurrentTeamId();
            $isSuperAdmin = \App\Services\TenantContext::isSuperAdmin();

            if ($teamId && !$isSuperAdmin) {
                $builder->where(function($query) use ($teamId) {
                    $query->where(function($q) use ($teamId) {
                        $q->where('channel_type', self::CHANNEL_INTERNAL)
                          ->where('team_id', $teamId);
                    })
                    ->orWhere(function($q) use ($teamId) {
                        $q->where('channel_type', self::CHANNEL_EXTERNAL)
                          ->where('requester_team_id', $teamId);
                    });
                });
            }
        });
        
        static::creating(function ($ticket) {
            $ticket->last_activity_at = now();
            
            if (!isset($ticket->channel_type)) {
                $ticket->channel_type = self::DEFAULT_CHANNEL_TYPE;
            }
            
            if ($ticket->channel_type === self::CHANNEL_EXTERNAL && !isset($ticket->requester_team_id)) {
                $ticket->requester_team_id = $ticket->team_id;
            }
            
            $ticket->is_external_support = ($ticket->channel_type === self::CHANNEL_EXTERNAL);
        });
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function requesterTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'requester_team_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SupportTicketCategory::class, 'category_id');
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by_user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(SupportTicketAudit::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', 'resolved');
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('status', 'closed');
    }

    public function scopeUrgent(Builder $query): Builder
    {
        return $query->where('priority', 'urgent');
    }

    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->whereNull('assigned_to_user_id');
    }

    public function scopeAssignedTo(Builder $query, int $userId): Builder
    {
        return $query->where('assigned_to_user_id', $userId);
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeByPriority(Builder $query, string $priority): Builder
    {
        return $query->where('priority', $priority);
    }

    public function scopeExternal(Builder $query): Builder
    {
        return $query->where('channel_type', 'external');
    }

    public function scopeInternal(Builder $query): Builder
    {
        return $query->where('channel_type', 'internal');
    }

    public function scopeForRequesterTeam(Builder $query, int $teamId): Builder
    {
        return $query->where('requester_team_id', $teamId);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['resolved', 'closed']);
    }

    public function isUrgent(): bool
    {
        return $this->priority === 'urgent';
    }

    public function isExternal(): bool
    {
        return $this->channel_type === 'external';
    }

    public function isInternal(): bool
    {
        return $this->channel_type === 'internal';
    }
}
