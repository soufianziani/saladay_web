<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonalInvoice extends Model
{
    protected $fillable = [
        'user_id',
        'client_request_id',
        'customer_name',
        'invoice_date',
        'invoice_time',
        'total',
        'print_count',
        'last_printed_at',
    ];

    protected $casts = [
        'invoice_date' => 'date:Y-m-d',
        'total' => 'decimal:2',
        'print_count' => 'integer',
        'last_printed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PersonalInvoiceItem::class);
    }
}
