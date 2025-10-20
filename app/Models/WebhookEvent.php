<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'x_request_id',
        'payment_id',
        'event_type',
        'status',
        'payload',
        'headers',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'headers' => 'array',
        'processed_at' => 'datetime',
    ];

    /**
     * Marca o evento como processado
     */
    public function markAsProcessed(): void
    {
        $this->update([
            'status' => 'processed',
            'processed_at' => now(),
        ]);
    }

    /**
     * Marca o evento como falho
     */
    public function markAsFailed(): void
    {
        $this->update([
            'status' => 'failed',
        ]);
    }

    /**
     * Verifica se o evento já foi processado
     */
    public function isProcessed(): bool
    {
        return $this->status === 'processed';
    }

    /**
     * Verifica se o evento está sendo processado
     */
    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    /**
     * Verifica se o evento falhou
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }
}
