<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'package_id',
        'hpp_per_unit',
        'packaging_cost',
        'additional_cost',
        'hpp_total',
        'target_margin',
        'recommended_price',
        'selling_price',
        'is_manual_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'hpp_per_unit' => 'decimal:2',
            'packaging_cost' => 'decimal:2',
            'additional_cost' => 'decimal:2',
            'hpp_total' => 'decimal:2',
            'target_margin' => 'decimal:4',
            'recommended_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'is_manual_price' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(ProductPackage::class, 'package_id');
    }
}
