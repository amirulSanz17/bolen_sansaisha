<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $variants = [
            ['name' => 'Bolen isi cokelat', 'sort_order' => 1],
            ['name' => 'Bolen cokelat keju', 'sort_order' => 2],
            ['name' => 'Bolen keju', 'sort_order' => 3],
            ['name' => 'Bolen cokelat tanpa pisang', 'sort_order' => 4],
            ['name' => 'Bolen keju tanpa pisang', 'sort_order' => 5],
        ];

        $products = collect();
        foreach ($variants as $variant) {
            $products->push(Product::firstOrCreate(
                ['name' => $variant['name']],
                [
                    'description' => null,
                    'base_hpp' => 0,
                    'is_active' => true,
                    'sort_order' => $variant['sort_order'],
                ]
            ));
        }

        // Pack of 4 is strictly omitted per PRD section 3.
        $packageDefs = [
            ['name' => 'Satuan', 'quantity' => 1, 'allow_mix' => false, 'sort_order' => 1],
            ['name' => 'Isi 5', 'quantity' => 5, 'allow_mix' => true, 'sort_order' => 2],
            ['name' => 'Isi 6', 'quantity' => 6, 'allow_mix' => true, 'sort_order' => 3],
            ['name' => 'Isi 8', 'quantity' => 8, 'allow_mix' => true, 'sort_order' => 4],
            ['name' => 'Isi 10', 'quantity' => 10, 'allow_mix' => true, 'sort_order' => 5],
        ];

        $packages = collect();
        foreach ($packageDefs as $pkg) {
            $packages->push(ProductPackage::firstOrCreate(
                ['quantity' => $pkg['quantity']],
                [
                    'name' => $pkg['name'],
                    'allow_mix' => $pkg['allow_mix'],
                    'default_packaging_cost' => 0,
                    'default_additional_cost' => 0,
                    'mix_target_margin' => 0.3000,
                    'mix_selling_price' => null,
                    'is_mix_manual_price' => false,
                    'is_active' => true,
                    'sort_order' => $pkg['sort_order'],
                ]
            ));
        }

        // Initialize unconfigured (0.00) price slots for the 5x5 matrix.
        foreach ($products as $product) {
            foreach ($packages as $package) {
                ProductPrice::firstOrCreate(
                    [
                        'product_id' => $product->id,
                        'package_id' => $package->id,
                    ],
                    [
                        'hpp_per_unit' => 0,
                        'packaging_cost' => 0,
                        'additional_cost' => 0,
                        'hpp_total' => 0,
                        'target_margin' => 0.3000,
                        'recommended_price' => 0,
                        'selling_price' => 0,
                        'is_manual_price' => false,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
