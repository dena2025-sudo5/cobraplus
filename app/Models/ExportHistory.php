<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'team_id',
        'report_type',
        'format',
        'filters',
        'exported_at',
        'file_size',
    ];

    protected $casts = [
        'filters' => 'array',
        'exported_at' => 'datetime',
        'file_size' => 'integer',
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

    /**
     * Get the user that created the export
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the team that owns the export
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Scope for team exports
     */
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    /**
     * Scope for specific report type
     */
    public function scopeReportType($query, $type)
    {
        return $query->where('report_type', $type);
    }

    /**
     * Scope for specific format
     */
    public function scopeFormat($query, $format)
    {
        return $query->where('format', $format);
    }
}