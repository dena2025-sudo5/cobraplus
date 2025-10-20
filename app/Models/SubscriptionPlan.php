<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'plan_code',
        'description',
        'price',
        'billing_period',
        'features',
        'max_users',
        'max_customers',
        'max_products',
        'max_transactions_monthly',
        'max_whatsapp_messages_monthly',
        'has_whatsapp',
        'has_reports',
        'status',
    ];

    protected $casts = [
        'features' => 'array',
        'price' => 'decimal:2',
        'has_whatsapp' => 'boolean',
        'has_reports' => 'boolean',
    ];

    protected $appends = [
        'formatted_price',
        'billing_period_text'
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TeamSubscription::class, 'plan_id');
    }

    public function getFormattedPriceAttribute(): string
    {
        $price = $this->price ?? 0;
        return 'R$ ' . number_format($price, 2, ',', '.');
    }

    public function getBillingPeriodTextAttribute(): string
    {
        return match($this->billing_period) {
            'monthly' => 'Mensal',
            'yearly' => 'Anual',
            default => $this->billing_period ?: 'Mensal',
        };
    }
}
