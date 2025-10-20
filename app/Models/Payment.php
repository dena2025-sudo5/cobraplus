<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_subscription_id',
        'team_id',
        'mp_payment_id',
        'external_reference',
        'amount',
        'currency',
        'payment_method',
        'status',
        'mp_status',
        'mp_status_detail',
        'mp_payment_data',
        'payer_email',
        'payer_name',
        'payer_document',
        'payer_document_type',
        'qr_code',
        'qr_code_base64',
        'description',
        'failure_reason',
        'processed_at',
        'expires_at'
    ];

    protected $casts = [
        'mp_payment_data' => 'array',
        'amount' => 'decimal:2',
        'processed_at' => 'datetime',
        'expires_at' => 'datetime'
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

    public function teamSubscription(): BelongsTo
    {
        return $this->belongsTo(TeamSubscription::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Verifica se o pagamento foi aprovado
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Verifica se o pagamento está pendente
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Verifica se o pagamento foi rejeitado
     */
    public function isRejected(): bool
    {
        return in_array($this->status, ['rejected', 'cancelled']);
    }

    /**
     * Verifica se o pagamento expirou
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Retorna o status formatado para exibição
     */
    public function getStatusTextAttribute(): string
    {
        return match($this->status) {
            'approved' => 'Aprovado',
            'pending' => 'Pendente',
            'in_process' => 'Em Processamento',
            'rejected' => 'Rejeitado',
            'cancelled' => 'Cancelado',
            'refunded' => 'Estornado',
            'charged_back' => 'Chargeback',
            default => ucfirst($this->status)
        };
    }

    /**
     * Retorna a cor do status para exibição
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'approved' => 'green',
            'pending', 'in_process' => 'yellow',
            'rejected', 'cancelled' => 'red',
            'refunded', 'charged_back' => 'orange',
            default => 'gray'
        };
    }

    /**
     * Retorna o método de pagamento formatado
     */
    public function getPaymentMethodTextAttribute(): string
    {
        return match($this->payment_method) {
            'pix' => 'PIX',
            'credit_card' => 'Cartão de Crédito',
            'debit_card' => 'Cartão de Débito',
            'bank_transfer' => 'Transferência Bancária',
            default => ucfirst(str_replace('_', ' ', $this->payment_method))
        };
    }

    /**
     * Atualiza o status do pagamento
     */
    public function updateStatus(string $status, ?string $statusDetail = null, ?array $paymentData = null): void
    {
        $this->update([
            'status' => $status,
            'mp_status' => $status,
            'mp_status_detail' => $statusDetail,
            'mp_payment_data' => $paymentData ? array_merge($this->mp_payment_data ?? [], $paymentData) : $this->mp_payment_data,
            'processed_at' => $status === 'approved' ? now() : $this->processed_at
        ]);
    }

    /**
     * Scope para pagamentos de uma equipe
     */
    public function scopeForTeam($query, int $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    /**
     * Scope para pagamentos por status
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope para pagamentos por método
     */
    public function scopeByPaymentMethod($query, string $method)
    {
        return $query->where('payment_method', $method);
    }

    /**
     * Verifica se é um pagamento PIX
     */
    public function isPix(): bool
    {
        return $this->payment_method === 'pix';
    }

    /**
     * Verifica se o PIX ainda é válido (não expirou)
     */
    public function isPixValid(): bool
    {
        return $this->isPix() && 
               $this->isPending() && 
               !$this->isExpired() &&
               !empty($this->qr_code);
    }

    /**
     * Retorna dados do PIX para o frontend
     */
    public function getPixData(): ?array
    {
        if (!$this->isPix()) {
            return null;
        }

        return [
            'mp_payment_id' => $this->mp_payment_id,
            'qr_code' => $this->qr_code,
            'qr_code_base64' => $this->qr_code_base64,
            'expires_at' => $this->expires_at?->toISOString(),
            'amount' => $this->amount,
            'status' => $this->status,
            'is_valid' => $this->isPixValid()
        ];
    }

    /**
     * Scope para buscar último PIX válido de uma equipe
     */
    public function scopeLatestValidPix($query, int $teamId)
    {
        return $query->where('team_id', $teamId)
                    ->where('payment_method', 'pix')
                    ->where('status', 'pending')
                    ->where('expires_at', '>', now())
                    ->whereNotNull('qr_code')
                    ->latest();
    }

    /**
     * Scope para buscar PIX por plan
     */
    public function scopeForPlan($query, int $planId)
    {
        return $query->whereHas('teamSubscription', function($q) use ($planId) {
            $q->where('plan_id', $planId);
        });
    }
}