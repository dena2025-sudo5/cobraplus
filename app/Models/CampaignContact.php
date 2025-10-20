<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignContact extends Model
{
    protected $fillable = [
        'team_id',
        'campaign_execution_id',
        'customer_id',
        'name',
        'phone',
        'custom_message',
        'variables',
        'source',
        'status',
        'retry_count',
        'last_retry_at',
        'error_message',
        'sent_at',
        'delivered_at',
        'read_at',
        'whatsapp_response'
    ];

    protected $casts = [
        'variables' => 'array',
        'whatsapp_response' => 'array',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
        'last_retry_at' => 'datetime'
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

    // Relacionamentos
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(CampaignExecution::class, 'campaign_execution_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // Scopes
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeSent($query)
    {
        return $query->whereIn('status', ['sent', 'delivered', 'read']);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    // Métodos auxiliares
    public function getFormattedPhone(): string
    {
        // Remove todos os caracteres não numéricos
        $phone = preg_replace('/[^0-9]/', '', $this->phone);
        
        // Se o telefone tem 11 dígitos (formato brasileiro), adiciona código do país
        if (strlen($phone) === 11) {
            $phone = '55' . $phone;
        }
        // Se tem 10 dígitos (formato antigo), adiciona 9 e código do país  
        elseif (strlen($phone) === 10) {
            // Para números fixos ou celulares antigos
            $ddd = substr($phone, 0, 2);
            $numero = substr($phone, 2);
            // Se não tem o 9 no celular, adiciona
            if (in_array($ddd, ['11', '12', '13', '14', '15', '16', '17', '18', '19', '21', '22', '24', '27', '28']) && strlen($numero) === 8 && !str_starts_with($numero, '9')) {
                $phone = '55' . $ddd . '9' . $numero;
            } else {
                $phone = '55' . $phone;
            }
        }
        // Se já tem 13 dígitos (55 + 11 dígitos), usar como está
        elseif (strlen($phone) === 13 && str_starts_with($phone, '55')) {
            // Já formatado corretamente
        }
        // Para outros casos, adicionar 55 se não tiver
        elseif (!str_starts_with($phone, '55')) {
            $phone = '55' . $phone;
        }
        
        return $phone . '@s.whatsapp.net';
    }

    public function getFinalMessage(string $templateMessage): string
    {
        $message = $this->custom_message ?: $templateMessage;
        
        // Substituir variáveis básicas
        $variables = [
            '{{nome}}' => $this->name,
            '{{telefone}}' => $this->phone,
        ];

        // Adicionar variáveis personalizadas se existirem
        if ($this->variables) {
            foreach ($this->variables as $key => $value) {
                $variables["{{" . $key . "}}"] = $value;
            }
        }

        // Adicionar variáveis do cliente se vinculado
        if ($this->customer) {
            $variables = array_merge($variables, [
                '{{empresa}}' => $this->customer->company_name ?: $this->customer->name,
                '{{email}}' => $this->customer->email,
                '{{cidade}}' => $this->customer->city,
                '{{estado}}' => $this->customer->state,
            ]);
        }

        return str_replace(array_keys($variables), array_values($variables), $message);
    }

    public function markAsSent(array $response = null): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
            'whatsapp_response' => $response
        ]);
    }

    public function markAsFailed(string $error): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $error
        ]);
    }

    public function markAsDelivered(): void
    {
        $this->update([
            'status' => 'delivered',
            'delivered_at' => now()
        ]);
    }

    public function markAsRead(): void
    {
        $this->update([
            'status' => 'read',
            'read_at' => now()
        ]);
    }
}
