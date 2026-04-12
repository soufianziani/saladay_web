<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderStockItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function order()
    {
        return $this->belongsTo(OrderStock::class, 'order_stock_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
