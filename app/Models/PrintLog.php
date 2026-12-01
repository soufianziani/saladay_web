<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintLog extends Model
{
    protected $fillable = [
        'printable_type',
        'printable_id',
        'ticket_type',
        'is_duplicate',
        'user_id',
        'cash_session_id',
        'status',
        'error_message',
        'printed_at',
    ];

    protected $casts = [
        'is_duplicate' => 'boolean',
        'printed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
