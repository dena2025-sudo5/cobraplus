<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class TeamSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'plan_id',
        'starts_at',
        'ends_at',
        'status',
        'payment_data',
    ];

    protected $casts = [
        'starts_at' => 'date',
        'ends_at' => 'date',
        'payment_data' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saved(function ($subscription) {
            Cache::forget("team.{$subscription->team_id}.current_plan");
        });

        static::deleted(function ($subscription) {
            Cache::forget("team.{$subscription->team_id}.current_plan");
        });
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function getStatusTextAttribute(): string
    {
        return match($this->status) {
            'active' => 'Ativo',
            'suspended' => 'Suspenso',
            'cancelled' => 'Cancelado',
            'trial' => 'Trial',
            default => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'active' => 'green',
            'suspended' => 'yellow',
            'cancelled' => 'red',
            'trial' => 'blue',
            default => 'gray',
        };
    }

    public function isExpired(): bool
    {
        if (!$this->ends_at) {
            return false;
        }
        return $this->ends_at->isPast();
    }

    public function daysRemaining(): int
    {
        if (!$this->ends_at) {
            return PHP_INT_MAX;
        }
        return max(0, now()->diffInDays($this->ends_at, false));
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trial']) && !$this->isExpired();
    }
}
