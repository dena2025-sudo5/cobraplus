<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasDueDateStatus;
use Carbon\Carbon;

class FinancialTransaction extends Model
{
    use HasFactory, HasDueDateStatus;

    protected $fillable = [
        'team_id',
        'sale_id',
        'customer_id',
        'supplier_id',
        'product_id',
        'type',
        'amount',
        'due_date',
        'paid_at',
        'status',
        'description',
        'notes',
        'payment_method',
        'reference_number',
        'category',
        'quantidade_mensalidades',
        'ciclo_cobranca',
        'intervalo_cobranca',
        'is_recurring',
        'parent_transaction_id',
        'installment_number',
        'installments',
        'attachments',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => \App\Casts\DateOnlyString::class,
        'paid_at' => 'datetime',
        'is_recurring' => 'boolean',
        'attachments' => 'array',
    ];

    protected $appends = [
        'formatted_amount',
        'days_until_due',
        'days_overdue',
        'is_overdue',
        'status_badge_class',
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Supplier::class);
    }

    public function parentTransaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class, 'parent_transaction_id');
    }

    public function childTransactions()
    {
        return $this->hasMany(FinancialTransaction::class, 'parent_transaction_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function notificationHistory()
    {
        return $this->hasMany(NotificationHistory::class);
    }

    // Accessors
    public function getFormattedAmountAttribute(): string
    {
        return 'R$ ' . number_format($this->amount, 2, ',', '.');
    }


    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            'paid' => 'bg-emerald-100 text-emerald-700',
            'overdue' => 'bg-red-100 text-red-700',
            'pending' => 'bg-yellow-100 text-yellow-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    // Scopes
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    public function scopeReceivables($query)
    {
        return $query->where('type', 'receivable');
    }

    public function scopePayables($query)
    {
        return $query->where('type', 'payable');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', '!=', 'paid')
                    ->whereDate('due_date', '<', Carbon::today());
    }

    public function scopeByMonth($query, $month, $year)
    {
        return $query->whereMonth('due_date', $month)
                    ->whereYear('due_date', $year);
    }

    public function scopeForSupplier($query, $supplierId)
    {
        return $query->where('supplier_id', $supplierId);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('description', 'like', "%{$search}%")
              ->orWhere('reference_number', 'like', "%{$search}%")
              ->orWhere('category', 'like', "%{$search}%")
              ->orWhereHas('supplier', function ($sq) use ($search) {
                  $sq->where('name', 'like', "%{$search}%");
              })
              ->orWhereHas('customer', function ($cq) use ($search) {
                  $cq->where('name', 'like', "%{$search}%");
              });
        });
    }

    public function scopeDueToday($query)
    {
        return $query->where('status', '!=', 'paid')
                    ->whereDate('due_date', Carbon::today());
    }

    public function scopeDueInDays($query, $days)
    {
        return $query->where('status', '!=', 'paid')
                    ->whereBetween('due_date', [
                        Carbon::today()->toDateString(),
                        Carbon::today()->addDays($days)->toDateString()
                    ]);
    }

    // Métodos
    public function markAsPaid($paymentMethod = null, $referenceNumber = null): bool
    {
        // Usar SalePaymentSyncService para sincronização bidirecional
        $syncService = new \App\Services\Refactored\SalePaymentSyncService();
        $result = $syncService->markTransactionPaid($this, $paymentMethod, $referenceNumber);

        // 🎉 ENVIAR CONFIRMAÇÃO DE PAGAMENTO via NotificationRules
        if ($result && $this->type === 'receivable' && $this->customer) {
            $this->sendPaymentConfirmationNotification();
        }

        return $result;
    }

    /**
     * 🎉 Envia notificação de confirmação de pagamento usando NotificationRules
     */
    private function sendPaymentConfirmationNotification(): void
    {
        \Log::info('🔥 sendPaymentConfirmationNotification: INICIADO', [
            'transaction_id' => $this->id,
            'team_id' => $this->team_id,
            'customer_id' => $this->customer_id
        ]);
        
        try {
            // Buscar regra de notificação de confirmação para este team
            $rule = NotificationRule::where('team_id', $this->team_id)
                ->where('template_category', 'confirmacao')
                ->where('is_active', true)
                ->first();

            if ($rule && $this->customer->phone) {
                // 🚀 Usar WhatsAppManager da nova arquitetura via dependency injection
                $team = \App\Models\Team::find($this->team_id);
                if ($team) {
                    $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                        'team' => $team
                    ]);
                    
                    // Substituir variáveis usando o método do NotificationRule
                    $message = $rule->replaceVariables($this->customer, $this);
                    
                    // Enviar mensagem
                    $result = $whatsAppManager->sendTextMessage($this->customer->phone, $message);
                    
                    // Registrar no histórico
                    \App\Models\NotificationHistory::create([
                        'team_id' => $this->team_id,
                        'notification_rule_id' => $rule->id,
                        'customer_id' => $this->customer->id,
                        'financial_transaction_id' => $this->id,
                        'phone' => $this->customer->phone,
                        'message' => $message,
                        'message_sent' => $message, // Corrigir campo obrigatório
                        'status' => $result['success'] ? 'sent' : 'failed',
                        'sent_at' => now(),
                        'api_response' => json_encode($result)
                    ]);
                    
                    \Log::info('✅ Confirmação de pagamento enviada via NotificationRule', [
                        'transaction_id' => $this->id,
                        'customer_id' => $this->customer->id,
                        'rule_id' => $rule->id,
                        'phone' => $this->customer->phone,
                        'whatsapp_result' => $result
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Log::error('❌ Erro ao enviar confirmação de pagamento', [
                'transaction_id' => $this->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function updateStatus(): void
    {
        if ($this->status !== 'paid' && $this->is_overdue) {
            $this->update(['status' => 'overdue']);
        } elseif ($this->status === 'overdue' && !$this->is_overdue) {
            $this->update(['status' => 'pending']);
        }
    }

    public static function updateOverdueStatuses(): void
    {
        static::where('status', 'pending')
            ->whereDate('due_date', '<', Carbon::today())
            ->update(['status' => 'overdue']);

        static::where('status', 'overdue')
            ->whereDate('due_date', '>=', Carbon::today())
            ->update(['status' => 'pending']);
    }
}