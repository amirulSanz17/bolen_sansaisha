<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemMix extends Model
{
    use HasFactory;

    protected $table = 'order_item_mix';

    protected $fillable = [
        'order_item_id',
        'product_id',
        'product_name_snapshot',
        'quantity',
        'hpp_per_unit_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'hpp_per_unit_snapshot' => 'decimal:2',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
