<?php

namespace App\Models;

use App\Services\OrderPackaging;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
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

    public function scopeAtStockThreshold(Builder $query): Builder
    {
        return $query->where('is_configured', true)->where('slug', '!=', 'sauce-salade')->whereColumn('current_quantity', '<=', 'alert_threshold');
    }

    public function stockPackage(): ?array
    {
        if ($this->unit === 'PCS') {
            $packSize = OrderPackaging::CATALOG[$this->slug][1] ?? null;
            if ($packSize !== null) {
                return ['size' => $packSize, 'label' => "Paquets de $packSize pièces"];
            }
            return match ($this->slug) {
                'cheddar', 'emmental' => ['size' => 24, 'label' => 'Paquets de 24 pièces'],
                'ananas' => ['size' => 8, 'label' => 'Boîtes de 8 pièces'],
                'strips', 'nuggets' => ['size' => 20, 'label' => 'Sachets de 1 kg (20 pièces)'],
                'poulet-croustillant' => ['size' => 10, 'label' => 'Sachets de 1 kg (10 pièces)'],
                'escalope' => ['size' => 15, 'label' => 'Sachets de 1 kg (15 pièces)'],
                default => null,
            };
        }

        return $this->is_sauce && $this->unit === 'L' ? ['size' => 1, 'label' => 'Bouteilles de 1 L'] : null;
    }
}
