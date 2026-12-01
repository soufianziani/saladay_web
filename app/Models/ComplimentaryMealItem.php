<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplimentaryMealItem extends Model
{
    protected $fillable = [
        'complimentary_meal_id',
        'product_id',
        'product_name',
        'variant_notes',
        'customizations_json',
        'customization_summary',
        'unit_price_snapshot',
        'quantity',
        'indicative_line_total',
    ];

    protected $casts = [
        'customizations_json' => 'array',
        'unit_price_snapshot' => 'decimal:2',
        'quantity' => 'integer',
        'indicative_line_total' => 'decimal:2',
    ];

    public function meal(): BelongsTo
    {
        return $this->belongsTo(ComplimentaryMeal::class, 'complimentary_meal_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
