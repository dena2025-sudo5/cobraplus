<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasDueDateStatus;
use Carbon\Carbon;

class AccountsPayable extends Model
{
    use HasFactory, HasDueDateStatus;

    protected $table = 'accounts_payable';

    protected $fillable = [
        'team_id',
        'supplier_id',
        'description',
        'amount',
        'due_date',
        'paid_at',
        'status',
        'payment_method',
        'reference_number',
        'category',
        'notes',
        'attachments',
        'installments',
        'installment_number',
        'parent_payable_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => \App\Casts\DateOnlyString::class,
        'paid_at' => 'datetime',
        'attachments' => 'array',
        'installments' => 'integer',
        'installment_number' => 'integer',
    ];

    protected $appends = [
        'formatted_amount',
        'days_until_due',
        'days_overdue',
        'is_overdue',
        'status_label',
        'installment_label',
    ];

    /**
     * Relacionamento com Team
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Relacionamento com Supplier
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Relacionamento com conta a pagar pai (para parcelas)
     */
    public function parentPayable(): BelongsTo
    {
        return $this->belongsTo(AccountsPayable::class, 'parent_payable_id');
    }

    /**
     * Relacionamento com parcelas filhas
     */
    public function childPayables(): HasMany
    {
        return $this->hasMany(AccountsPayable::class, 'parent_payable_id');
    }

    /**
     * Accessor para valor formatado
     */
    public function getFormattedAmountAttribute(): string
    {
        return 'R$ ' . number_format($this->amount, 2, ',', '.');
    }


    /**
     * Accessor para label do status
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => $this->is_overdue ? 'Em Atraso' : 'Pendente',
            'paid' => 'Pago',
            'cancelled' => 'Cancelado',
            'partial' => 'Parcialmente Pago',
            default => 'Desconhecido',
        };
    }

    /**
     * Accessor para label da parcela
     */
    public function getInstallmentLabelAttribute(): ?string
    {
        if (!$this->installments || !$this->installment_number) {
            return null;
        }

        return "{$this->installment_number}/{$this->installments}";
    }

    /**
     * Scope para contas pendentes
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope para contas pagas
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    /**
     * Scope para contas em atraso
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'pending')
                    ->whereDate('due_date', '<', Carbon::today());
    }

    /**
     * Scope para contas que vencem hoje
     */
    public function scopeDueToday($query)
    {
        return $query->where('status', 'pending')
                    ->whereDate('due_date', Carbon::today());
    }

    /**
     * Scope para contas que vencem em X dias
     */
    public function scopeDueInDays($query, $days)
    {
        return $query->where('status', 'pending')
                    ->whereBetween('due_date', [
                        Carbon::today()->toDateString(),
                        Carbon::today()->addDays($days)->toDateString()
                    ]);
    }

    /**
     * Scope para busca por descrição ou referência
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('description', 'like', "%{$search}%")
              ->orWhere('reference_number', 'like', "%{$search}%")
              ->orWhere('category', 'like', "%{$search}%")
              ->orWhereHas('supplier', function ($sq) use ($search) {
                  $sq->where('name', 'like', "%{$search}%");
              });
        });
    }

    /**
     * Scope para contas de uma equipe específica
     */
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    /**
     * Scope para contas de um fornecedor específico
     */
    public function scopeForSupplier($query, $supplierId)
    {
        return $query->where('supplier_id', $supplierId);
    }

    /**
     * Scope para contas por categoria
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope para contas por método de pagamento
     */
    public function scopeByPaymentMethod($query, $method)
    {
        return $query->where('payment_method', $method);
    }

    /**
     * Marcar como pago
     */
    public function markAsPaid($paymentMethod = null, $paidAt = null): bool
    {
        $this->status = 'paid';
        $this->paid_at = $paidAt ?? Carbon::now();
        
        if ($paymentMethod) {
            $this->payment_method = $paymentMethod;
        }

        return $this->save();
    }

    /**
     * Cancelar conta a pagar
     */
    public function cancel(): bool
    {
        $this->status = 'cancelled';
        return $this->save();
    }

    /**
     * Verificar se é uma parcela
     */
    public function isInstallment(): bool
    {
        return !is_null($this->parent_payable_id);
    }

    /**
     * Verificar se tem parcelas
     */
    public function hasInstallments(): bool
    {
        return $this->childPayables()->exists();
    }

    /**
     * Retorna a cor do status para a interface
     */
    public function getStatusColor(): string
    {
        if ($this->is_overdue) {
            return 'red';
        }

        return match ($this->status) {
            'paid' => 'green',
            'pending' => $this->days_until_due <= 7 ? 'yellow' : 'blue',
            'cancelled' => 'gray',
            'partial' => 'orange',
            default => 'gray',
        };
    }

    /**
     * Retorna o ícone do status para a interface
     */
    public function getStatusIcon(): string
    {
        return match ($this->status) {
            'paid' => 'check-circle',
            'pending' => $this->is_overdue ? 'exclamation-triangle' : 'clock',
            'cancelled' => 'times-circle',
            'partial' => 'minus-circle',
            default => 'question-circle',
        };
    }
}