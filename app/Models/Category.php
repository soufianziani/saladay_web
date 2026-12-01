<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'image',
        'available',
    ];

    protected $casts = [
        'available' => 'boolean',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute()
    {
        if (!$this->image) {
            return null;
        }

        return str_replace('localhost', '127.0.0.1', Storage::disk('public')->url($this->image));
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
