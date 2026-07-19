<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'product_id', 'region_id', 'quantity_available', 'unit',
        'price_per_unit', 'description', 'images', 'harvest_date',
        'latitude', 'longitude', 'status',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'harvest_date' => 'date',
            'quantity_available' => 'decimal:2',
            'price_per_unit' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}