<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutorialView extends Model
{
    protected $fillable = [
        'tutorial_id',
        'user_id',
        'team_id',
        'completed',
        'watch_time_seconds',
        'reaction',
        'comment',
        'comment_resolved',
        'last_watched_at'
    ];

    protected $casts = [
        'completed' => 'boolean',
        'comment_resolved' => 'boolean',
        'watch_time_seconds' => 'integer',
        'last_watched_at' => 'datetime'
    ];

    // Relacionamentos
    public function tutorial(): BelongsTo
    {
        return $this->belongsTo(Tutorial::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    // Acessores
    public function getProgressPercentageAttribute()
    {
        if (!$this->tutorial || !$this->tutorial->duration_seconds) return 0;
        
        return min(100, round(($this->watch_time_seconds / $this->tutorial->duration_seconds) * 100, 1));
    }

    public function getFormattedWatchTimeAttribute()
    {
        $minutes = floor($this->watch_time_seconds / 60);
        $seconds = $this->watch_time_seconds % 60;
        
        return sprintf('%d:%02d', $minutes, $seconds);
    }
}
