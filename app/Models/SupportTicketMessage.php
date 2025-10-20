<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class SupportTicketMessage extends Model
{
    protected $fillable = [
        'support_ticket_id',
        'user_id',
        'team_id',
        'body',
        'visibility',
        'metadata',
        'is_edited',
        'edited_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_edited' => 'boolean',
        'edited_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::addGlobalScope('message_team_scope_conditional', function (Builder $builder) {
            $teamId = \App\Services\TenantContext::getCurrentTeamId();
            $isSuperAdmin = \App\Services\TenantContext::isSuperAdmin();

            if ($teamId && !$isSuperAdmin) {
                $builder->whereHas('ticket', function($query) use ($teamId) {
                    $query->where(function($q) use ($teamId) {
                        $q->where('channel_type', SupportTicket::CHANNEL_INTERNAL)
                          ->where('team_id', $teamId);
                    })
                    ->orWhere(function($q) use ($teamId) {
                        $q->where('channel_type', SupportTicket::CHANNEL_EXTERNAL)
                          ->where('requester_team_id', $teamId);
                    });
                });
            }
        });
        
        static::created(function ($message) {
            $message->ticket->update(['last_activity_at' => now()]);
        });
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SupportTicketAttachment::class, 'support_ticket_message_id');
    }

    public function isPublic(): bool
    {
        return $this->visibility === 'public';
    }

    public function isInternal(): bool
    {
        return $this->visibility === 'internal';
    }
}
