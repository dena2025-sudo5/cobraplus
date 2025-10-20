<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'category_id',
        'name',
        'description',
        'sku',
        'price',
        'cost_price',
        'stock_quantity',
        'min_stock',
        'unit',
        'barcode',
        'images',
        'is_active',
        'track_stock',
        'weight',
        'dimensions',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'weight' => 'decimal:3',
        'stock_quantity' => 'integer',
        'min_stock' => 'integer',
        'is_active' => 'boolean',
        'track_stock' => 'boolean',
        'images' => 'array',
        'dimensions' => 'array',
    ];

    protected $appends = [
        'formatted_price',
        'formatted_cost_price',
        'stock_status',
        'profit_margin',
        'main_image',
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
     * Relacionamento com Category
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relacionamento com itens de venda
     */
    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * Scope para produtos ativos
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para filtrar por equipe
     */
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    /**
     * Accessor para preço formatado
     */
    public function getFormattedPriceAttribute()
    {
        return 'R$ ' . number_format($this->price, 2, ',', '.');
    }

    /**
     * Accessor para preço de custo formatado
     */
    public function getFormattedCostPriceAttribute()
    {
        if (!$this->cost_price) {
            return null;
        }
        return 'R$ ' . number_format($this->cost_price, 2, ',', '.');
    }

    /**
     * Accessor para status do estoque
     */
    public function getStockStatusAttribute()
    {
        if (!$this->track_stock) {
            return [
                'text' => 'Não controlado',
                'color' => 'gray'
            ];
        }

        if ($this->stock_quantity <= 0) {
            return [
                'text' => 'Sem estoque',
                'color' => 'red'
            ];
        }

        if ($this->stock_quantity <= $this->min_stock) {
            return [
                'text' => 'Estoque baixo',
                'color' => 'yellow'
            ];
        }

        return [
            'text' => 'Em estoque',
            'color' => 'green'
        ];
    }

    /**
     * Scope para produtos com estoque baixo
     */
    public function scopeLowStock($query)
    {
        return $query->where('track_stock', true)
                    ->whereColumn('stock_quantity', '<=', 'min_stock');
    }

    /**
     * Scope para busca
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
        });
    }



    /**
     * Accessor para margem de lucro
     */
    public function getProfitMarginAttribute()
    {
        if (!$this->cost_price || $this->cost_price == 0) return null;
        return round((($this->price - $this->cost_price) / $this->cost_price) * 100, 2);
    }



    /**
     * Accessor para primeira imagem
     */
    public function getMainImageAttribute()
    {
        return $this->images && count($this->images) > 0 ? $this->images[0] : null;
    }
}