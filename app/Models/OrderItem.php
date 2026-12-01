<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'package_id',
        'product_name_snapshot',
        'package_name_snapshot',
        'package_qty_snapshot',
        'is_mix',
        'quantity',
        'unit_price_snapshot',
        'hpp_snapshot',
        'subtotal',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'package_qty_snapshot' => 'integer',
            'is_mix' => 'boolean',
            'quantity' => 'integer',
            'unit_price_snapshot' => 'decimal:2',
            'hpp_snapshot' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(ProductPackage::class, 'package_id');
    }

    public function mixItems(): HasMany
    {
        return $this->hasMany(OrderItemMix::class);
    }
}
