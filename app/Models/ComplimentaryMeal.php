<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComplimentaryMeal extends Model
{
    public const TYPE_PERSONNEL = 'personnel';
    public const TYPE_FAMILY = 'family';

    public const STATUS_APPROVED = 'approved';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'meal_type',
        'beneficiary_name',
        'meal_date',
        'meal_time',
        'notes',
        'indicative_total',
        'collected_amount',
        'approved_by_user_id',
        'approved_at',
        'cashier_user_id',
        'cash_session_id',
        'shift_key',
        'sequence_number',
        'ticket_number',
        'client_request_id',
        'status',
        'prep_status',
        'cancelled_by_user_id',
        'cancelled_at',
        'cancellation_reason',
        'receipt_print_count',
        'last_receipt_printed_at',
        'kitchen_print_count',
        'kitchen_print_status',
        'last_kitchen_printed_at',
    ];

    protected $casts = [
        'meal_date' => 'date:Y-m-d',
        'sequence_number' => 'integer',
        'indicative_total' => 'decimal:2',
        'collected_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'receipt_print_count' => 'integer',
        'last_receipt_printed_at' => 'datetime',
        'kitchen_print_count' => 'integer',
        'last_kitchen_printed_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ComplimentaryMealItem::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_user_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }
}
