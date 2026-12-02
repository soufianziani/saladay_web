<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'complete';
    public const STATUS_CANCELLED = 'cancel';
    public const PAYMENT_CASH = 'cash';
    public const PAYMENT_CARD = 'card';
    public const PAYMENT_PLATFORM = 'platform';
    public const DISCOUNT_PLATFORMS = ['Canzi', 'Ohay', 'Glovo'];

    protected $fillable = [
        'user_id',
        'cash_session_id',
        'cash_register_id',
        'total',
        'discount',
        'mnt_recu',
        'mnt_rendu',
        'status',
        'prep_status',
        'customer_print_status',
        'kitchen_print_status',
        'customer_print_count',
        'kitchen_print_count',
        'client_request_id',
        'local_display_time',
        'daily_number',
        'payment_method',
        'discount_platform',
        'platform_commission',
        'offered_fries_quantity',
        'cancelled_at',
        'cancelled_by_user_id',
        'cancellation_reason',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'discount' => 'decimal:2',
        'platform_commission' => 'decimal:2',
        'mnt_recu' => 'decimal:2',
        'mnt_rendu' => 'decimal:2',
        'offered_fries_quantity' => 'integer',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'cash_session_id');
    }

    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (!$order->discount) {
                $order->discount = 0;
            }
            if (!$order->total) {
                $order->total = 0;
            }
            
            // Calculate mnt_rendu if mnt_recu is set
            if ($order->mnt_recu) {
                $order->mnt_rendu = max(0, $order->mnt_recu - $order->total);
            }
        });

        static::created(function ($order) {
            // Update total after order items are saved
            $total = $order->orderItems()->sum('price');
            if ($total > 0) {
                $order->total = $total - ($order->discount ?? 0);
                $order->mnt_rendu = max(0, $order->mnt_recu - $order->total);
                $order->save();
            }
        });
    }
}
