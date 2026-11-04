<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RawMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'supplier_id',
        'name',
        'code',
        'description',
        'image',
        'stock',
        'minimum_stock',
        'max_stock',
        'unit',
        'price',
        'last_purchase_date',
    ];

    protected $casts = [
        'stock' => 'integer',
        'minimum_stock' => 'integer',
        'max_stock' => 'integer',
        'is_active' => 'boolean',
        'price' => 'decimal:2',
        'last_purchase_date' => 'date',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function shelfLifeGuide(): HasOne
    {
        return $this->hasOne(ShelfLifeGuide::class);
    }

    public function storageBatches(): HasMany
    {
        return $this->hasMany(StorageBatch::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function getIsLowStockAttribute()
    {
        return $this->minimum_stock > 0 && $this->stock <= $this->minimum_stock;
    }

    public function getNeedsReorderAttribute()
    {
        return $this->minimum_stock > 0 && $this->stock < $this->minimum_stock;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function remainingStockCapacity(): ?int
    {
        return $this->max_stock === null ? null : max(0, $this->max_stock - $this->stock);
    }
}
