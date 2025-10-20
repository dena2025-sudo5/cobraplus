<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'customer_id',
        'user_id',
        'sale_number',
        'sale_date',
        'due_date',
        'subtotal',
        'discount',
        'total',
        'status',
        'payment_method',
        'installments',
        'notes',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    // Boot method para gerar número da venda
    protected static function boot()
    {
        parent::boot();
        
        // Aplicar Global Scope para garantir isolamento entre teams
        static::addGlobalScope(new \App\Models\Scopes\TeamScope());
        
        static::creating(function ($sale) {
            if (empty($sale->sale_number)) {
                $sale->sale_number = static::generateSaleNumber($sale->team_id);
            }
        });
    }

    // Relacionamentos
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    // Scopes
    public function scopeForTeam(Builder $query, int $teamId): Builder
    {
        return $query->where('team_id', $teamId);
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeByCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeByPeriod(Builder $query, $startDate, $endDate): Builder
    {
        return $query->whereBetween('sale_date', [$startDate, $endDate]);
    }

    // Métodos auxiliares
    public static function generateSaleNumber(int $teamId): string
    {
        $prefix = 'V' . str_pad($teamId, 3, '0', STR_PAD_LEFT);
        $year = date('Y');
        $month = date('m');
        
        // Buscar o último número da venda do mês
        $lastSale = static::where('team_id', $teamId)
            ->where('sale_number', 'like', "$prefix$year$month%")
            ->orderByDesc('sale_number')
            ->first();
            
        if ($lastSale) {
            $lastNumber = intval(substr($lastSale->sale_number, -4));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }
        
        return $prefix . $year . $month . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending' => 'Pendente',
            'completed' => 'Concluída',
            'cancelled' => 'Cancelada',
            default => ucfirst($this->status)
        };
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match($this->payment_method) {
            'cash' => 'Dinheiro',
            'card' => 'Cartão',
            'pix' => 'PIX',
            'bank_transfer' => 'Transferência',
            'installment' => 'Parcelado',
            default => $this->payment_method ? ucfirst($this->payment_method) : '-'
        };
    }

    public function canBeEdited(): bool
    {
        return $this->status === 'pending';
    }

    public function canBeCancelled(): bool
    {
        return $this->status !== 'cancelled';
    }
}
