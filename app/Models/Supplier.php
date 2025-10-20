<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'name',
        'email',
        'phone',
        'address',
        'city',
        'state',
        'zipcode',
        'document',
        'status',
        'notes',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    protected $appends = [
        'formatted_document',
        'full_address',
        'total_debt',
        'overdue_debt',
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
     * Relacionamento com Team
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Relacionamento com contas a pagar
     */
    public function accountsPayable(): HasMany
    {
        return $this->hasMany(AccountsPayable::class);
    }

    /**
     * Contas a pagar pendentes
     */
    public function pendingPayables(): HasMany
    {
        return $this->hasMany(AccountsPayable::class)->where('status', 'pending');
    }

    /**
     * Contas a pagar em atraso
     */
    public function overduePayables(): HasMany
    {
        return $this->hasMany(AccountsPayable::class)
            ->where('status', 'pending')
            ->where('due_date', '<', now());
    }

    /**
     * Contas a pagar pagas
     */
    public function paidPayables(): HasMany
    {
        return $this->hasMany(AccountsPayable::class)->where('status', 'paid');
    }

    /**
     * Accessor para documento formatado
     */
    public function getFormattedDocumentAttribute(): ?string
    {
        if (!$this->document) {
            return null;
        }

        $document = preg_replace('/\D/', '', $this->document);

        if (strlen($document) === 11) {
            // CPF: 000.000.000-00
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $document);
        } elseif (strlen($document) === 14) {
            // CNPJ: 00.000.000/0000-00
            return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $document);
        }

        return $this->document;
    }

    /**
     * Accessor para endereço completo
     */
    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address,
            $this->city,
            $this->state,
            $this->zipcode,
        ]);

        return implode(', ', $parts);
    }

    /**
     * Accessor para total de dívidas
     */
    public function getTotalDebtAttribute(): float
    {
        return $this->pendingPayables()->sum('amount');
    }

    /**
     * Accessor para dívidas em atraso
     */
    public function getOverdueDebtAttribute(): float
    {
        return $this->overduePayables()->sum('amount');
    }

    /**
     * Scope para fornecedores ativos
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope para fornecedores inativos
     */
    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    /**
     * Scope para busca por nome ou documento
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('document', 'like', "%{$search}%")
              ->orWhere('phone', 'like', "%{$search}%");
        });
    }

    /**
     * Scope para fornecedores de uma equipe específica
     */
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    /**
     * Verifica se o fornecedor tem dívidas pendentes
     */
    public function hasDebt(): bool
    {
        return $this->total_debt > 0;
    }

    /**
     * Verifica se o fornecedor tem dívidas em atraso
     */
    public function hasOverdueDebt(): bool
    {
        return $this->overdue_debt > 0;
    }

    /**
     * Retorna o status da dívida do fornecedor
     */
    public function getDebtStatus(): string
    {
        if ($this->hasOverdueDebt()) {
            return 'overdue';
        }

        if ($this->hasDebt()) {
            return 'pending';
        }

        return 'clear';
    }

    /**
     * Retorna a cor do status da dívida para a interface
     */
    public function getDebtStatusColor(): string
    {
        return match ($this->getDebtStatus()) {
            'overdue' => 'red',
            'pending' => 'yellow',
            'clear' => 'green',
            default => 'gray',
        };
    }
}