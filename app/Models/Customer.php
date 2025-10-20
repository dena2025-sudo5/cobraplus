<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Customer extends Model
{
    protected $fillable = [
        'team_id',
        'name',
        'document',
        'email',
        'phone',
        'birth_date',
        'address',
        'status',
        'notes',
    ];

    protected $casts = [
        'address' => 'array',
        'birth_date' => \App\Casts\DateOnlyString::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Atributos que devem ser incluídos na serialização
     */
    protected $appends = [
        'formatted_document',
        'formatted_phone',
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
     * Relacionamento com Sales
     */
    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Relacionamento com FinancialTransactions
     */
    public function financialTransactions()
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    /**
     * Scope para filtrar apenas clientes ativos
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope para filtrar por equipe
     */
    public function scopeForTeam(Builder $query, int $teamId): Builder
    {
        return $query->where('team_id', $teamId);
    }

    /**
     * Scope para busca por nome, documento ou email
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('document', 'LIKE', "%{$search}%")
              ->orWhere('email', 'LIKE', "%{$search}%");
        });
    }

    /**
     * Accessor para formatar documento
     */
    public function getFormattedDocumentAttribute(): ?string
    {
        if (!$this->document) return null;
        
        $doc = preg_replace('/[^0-9]/', '', $this->document);
        
        if (strlen($doc) === 11) {
            // CPF: XXX.XXX.XXX-XX
            return substr($doc, 0, 3) . '.' . substr($doc, 3, 3) . '.' . substr($doc, 6, 3) . '-' . substr($doc, 9, 2);
        } elseif (strlen($doc) === 14) {
            // CNPJ: XX.XXX.XXX/XXXX-XX
            return substr($doc, 0, 2) . '.' . substr($doc, 2, 3) . '.' . substr($doc, 5, 3) . '/' . substr($doc, 8, 4) . '-' . substr($doc, 12, 2);
        }
        
        return $this->document;
    }

    /**
     * Accessor para formatar telefone
     */
    public function getFormattedPhoneAttribute(): ?string
    {
        if (!$this->phone) return null;
        
        $phone = preg_replace('/[^0-9]/', '', $this->phone);
        
        if (strlen($phone) === 11) {
            // Celular: (XX) XXXXX-XXXX
            return '(' . substr($phone, 0, 2) . ') ' . substr($phone, 2, 5) . '-' . substr($phone, 7, 4);
        } elseif (strlen($phone) === 10) {
            // Fixo: (XX) XXXX-XXXX
            return '(' . substr($phone, 0, 2) . ') ' . substr($phone, 2, 4) . '-' . substr($phone, 6, 4);
        }
        
        return $this->phone;
    }

    /**
     * Verifica se o cliente está ativo
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Ativa o cliente
     */
    public function activate(): void
    {
        $this->update(['status' => 'active']);
    }

    /**
     * Desativa o cliente
     */
    public function deactivate(): void
    {
        $this->update(['status' => 'inactive']);
    }
}
