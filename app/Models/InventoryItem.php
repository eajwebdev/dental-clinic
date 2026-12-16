<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity' => 'integer',
        'reorder_level' => 'integer',
        'unit_cost' => 'integer',
        'is_active' => 'boolean',
    ];

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** @param Builder<self> $query */
    public function scopeLow(Builder $query): void
    {
        $query->where('is_active', true)->whereColumn('quantity', '<=', 'reorder_level');
    }

    public function isLow(): bool
    {
        return $this->quantity <= $this->reorder_level;
    }
}
