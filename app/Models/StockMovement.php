<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPE_INITIAL = 'initial';
    public const TYPE_DEDUCTION = 'deduction';
    public const TYPE_REVERSAL = 'reversal';
    public const TYPE_ADJUSTMENT = 'adjustment';

    protected $fillable = [
        'ingredient_id',
        'reference_type',
        'reference_id',
        'movement_type',
        'quantity_delta',
        'balance_after',
        'user_id',
        'idempotency_key',
        'notes',
    ];

    protected $casts = [
        'quantity_delta' => 'decimal:3',
        'balance_after' => 'decimal:3',
    ];

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
