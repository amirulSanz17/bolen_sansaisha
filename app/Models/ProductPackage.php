<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class ProductPackage extends Model
{
    use HasFactory;

    public const ALLOWED_QUANTITIES = [1, 5, 6, 8, 10];

    protected $fillable = [
        'name',
        'quantity',
        'allow_mix',
        'mix_selling_price',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'allow_mix' => 'boolean',
            'mix_selling_price' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProductPackage $package): void {
            if (! in_array((int) $package->quantity, self::ALLOWED_QUANTITIES, true)) {
                throw new InvalidArgumentException('Ukuran paket harus satuan, isi 5, isi 6, isi 8, atau isi 10.');
            }
        });
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class, 'package_id');
    }
}
