<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class ProductPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'quantity',
        'allow_mix',
        'default_packaging_cost',
        'default_additional_cost',
        'mix_target_margin',
        'mix_selling_price',
        'is_mix_manual_price',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'allow_mix' => 'boolean',
            'default_packaging_cost' => 'decimal:2',
            'default_additional_cost' => 'decimal:2',
            'mix_target_margin' => 'decimal:4',
            'mix_selling_price' => 'decimal:2',
            'is_mix_manual_price' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Business rule: pack of 4 is strictly prohibited across configuration and UI.
        static::saving(function (ProductPackage $package): void {
            if ((int) $package->quantity === 4) {
                throw new InvalidArgumentException('Paket isi 4 tidak diperbolehkan sesuai aturan bisnis.');
            }
            if ((int) $package->quantity < 1) {
                throw new InvalidArgumentException('Jumlah isi paket minimal 1.');
            }
        });
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class, 'package_id');
    }
}
