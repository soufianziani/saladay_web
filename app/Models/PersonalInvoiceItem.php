<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalInvoiceItem extends Model
{
    protected $fillable = [
        'personal_invoice_id',
        'product_id',
        'product_name',
        'unit_price',
        'quantity',
        'line_total',
        'is_manual',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'quantity' => 'integer',
        'line_total' => 'decimal:2',
        'is_manual' => 'boolean',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PersonalInvoice::class, 'personal_invoice_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
