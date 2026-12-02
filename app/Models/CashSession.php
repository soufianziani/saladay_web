<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'user_id',
        'cash_register_id',
        'status',
        'opening_float',
        'closing_cash_counted',
        'closing_cash_expected',
        'closing_card_total',
        'closing_card_counted',
        'closing_variance',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'opening_float' => 'decimal:2',
        'closing_cash_counted' => 'decimal:2',
        'closing_cash_expected' => 'decimal:2',
        'closing_card_total' => 'decimal:2',
        'closing_card_counted' => 'decimal:2',
        'closing_variance' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function completedSalesTotal(string $paymentMethod): float
    {
        return (float) $this->orders()
            ->where('status', Order::STATUS_COMPLETED)
            ->where('payment_method', $paymentMethod)
            ->sum('total');
    }

    public function cardVariance(): ?float
    {
        return $this->closing_card_counted === null
            ? null
            : round((float) $this->closing_card_counted - (float) $this->closing_card_total, 2);
    }

    public function complimentaryMeals(): HasMany
    {
        return $this->hasMany(ComplimentaryMeal::class);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }
}
