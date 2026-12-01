<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'unit',
        'category',
        'is_sauce',
        'is_configured',
        'initial_quantity',
        'current_quantity',
        'alert_threshold',
    ];

    protected $casts = [
        'is_sauce' => 'boolean',
        'is_configured' => 'boolean',
        'initial_quantity' => 'decimal:3',
        'current_quantity' => 'decimal:3',
        'alert_threshold' => 'decimal:3',
    ];

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(): bool
    {
        if (! $this->is_configured || $this->current_quantity === null) {
            return false;
        }

        return (float) $this->current_quantity <= (float) $this->alert_threshold;
    }
}
