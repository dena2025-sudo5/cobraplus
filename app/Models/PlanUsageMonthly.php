<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanUsageMonthly extends Model
{
    use HasFactory;

    protected $table = 'plan_usage_monthlies';

    protected $fillable = [
        'team_id',
        'period_month',
        'whatsapp_messages_sent',
        'transactions_count',
    ];

    protected $casts = [
        'whatsapp_messages_sent' => 'integer',
        'transactions_count' => 'integer',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public static function getCurrentMonthUsage(int $teamId): self
    {
        $currentMonth = now()->format('Y-m-01');

        return static::firstOrCreate(
            [
                'team_id' => $teamId,
                'period_month' => $currentMonth,
            ],
            [
                'whatsapp_messages_sent' => 0,
                'transactions_count' => 0,
            ]
        );
    }
}
