<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class VerificationCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'channel',
        'code_hash',
        'resend_counter',
        'expires_at',
        'consumed_at',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    const CHANNEL_WHATSAPP = 'whatsapp';
    const CHANNEL_EMAIL = 'email';

    /**
     * Relacionamento com usuário
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Verifica se o código ainda é válido
     */
    public function isValid(): bool
    {
        return $this->is_active && 
               is_null($this->consumed_at) && 
               $this->expires_at->isFuture();
    }

    /**
     * Verifica se o código fornecido corresponde ao hash
     */
    public function verifyCode(string $code): bool
    {
        return Hash::check($code, $this->code_hash);
    }

    /**
     * Marca o código como consumido e inativo
     */
    public function markAsConsumed(): void
    {
        $this->update([
            'consumed_at' => now(),
            'is_active' => false
        ]);
    }

    /**
     * Incrementa o contador de reenvios
     */
    public function incrementResendCounter(): void
    {
        $this->increment('resend_counter');
    }

    /**
     * Scopes para consultas comuns
     */
    public function scopeValid(Builder $query): Builder
    {
        return $query->where('is_active', true)
                    ->whereNull('consumed_at')
                    ->where('expires_at', '>', now());
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForChannel(Builder $query, string $channel): Builder
    {
        return $query->where('channel', $channel);
    }
}