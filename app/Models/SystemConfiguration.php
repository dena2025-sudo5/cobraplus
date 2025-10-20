<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'key',
        'value',
        'type',
        'description',
        'group',
    ];

    protected $casts = [
        'value' => 'string',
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

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function getValueAttribute($value)
    {
        return match($this->type) {
            'boolean' => (bool) $value,
            'integer' => (int) $value,
            'json' => json_decode($value, true),
            default => $value,
        };
    }

    public function setValueAttribute($value): void
    {
        $this->attributes['value'] = match($this->type) {
            'boolean' => $value ? '1' : '0',
            'integer' => (string) $value,
            'json' => json_encode($value),
            default => $value,
        };
    }

    public static function get(string $key, $default = null, ?int $teamId = null)
    {
        $teamId = $teamId ?? auth()->user()?->current_team_id;
        
        $config = static::where('team_id', $teamId)
            ->where('key', $key)
            ->first();

        // Se não encontrou e é uma configuração do Mercado Pago, busca no team super admin (ID 1)
        if (!$config && str_starts_with($key, 'mercado_pago_') && $teamId !== 1) {
            $config = static::where('team_id', 1)
                ->where('key', $key)
                ->first();
                
            \Log::info("SystemConfiguration: Fallback para super admin", [
                'key' => $key,
                'original_team_id' => $teamId,
                'fallback_team_id' => 1,
                'found' => $config ? true : false
            ]);
        }

        return $config ? $config->value : $default;
    }

    public static function getForTeam(int $teamId, string $key, $default = null)
    {
        $config = static::where('team_id', $teamId)
            ->where('key', $key)
            ->first();

        return $config ? $config->value : $default;
    }

    public static function set(string $key, $value, string $type = 'string', ?int $teamId = null): void
    {
        $teamId = $teamId ?? auth()->user()->current_team_id;
        
        // Determinar grupo automaticamente baseado na chave
        $group = static::determineGroup($key);
        
        \Log::info("SystemConfiguration::set chamado", [
            'key' => $key,
            'value' => $value,
            'type' => $type,
            'team_id' => $teamId,
            'group' => $group
        ]);
        
        $result = static::updateOrCreate(
            ['team_id' => $teamId, 'key' => $key],
            ['value' => $value, 'type' => $type, 'group' => $group]
        );
        
        \Log::info("SystemConfiguration::set resultado", [
            'id' => $result->id,
            'created' => $result->wasRecentlyCreated
        ]);
    }

    private static function determineGroup(string $key): string
    {
        if (str_starts_with($key, 'whatsapp_')) {
            return 'whatsapp';
        }
        
        if (str_starts_with($key, 'smtp_')) {
            return 'email';
        }
        
        if (in_array($key, ['tax_regime', 'default_tax_rate'])) {
            return 'fiscal';
        }
        
        if (str_starts_with($key, 'company_')) {
            return 'general';
        }
        
        if (str_starts_with($key, 'mercado_pago_')) {
            return 'mercado_pago';
        }
        
        if (str_starts_with($key, 'google_recaptcha_')) {
            return 'google';
        }
        
        if (str_starts_with($key, 'seo_')) {
            return 'seo';
        }
        
        return 'general';
    }
}
