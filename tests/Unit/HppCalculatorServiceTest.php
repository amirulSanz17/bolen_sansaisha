<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\ProductPackage;
use App\Services\HppCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class HppCalculatorServiceTest extends TestCase
{
    use RefreshDatabase;

    private HppCalculatorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new HppCalculatorService();
    }

    public function test_recommended_price_uses_margin_formula_not_markup(): void
    {
        // PRD / Master prompt benchmark: HPP = 2000, Target Margin = 40% (0.40) => 3333.33
        $recommended = $this->service->calculateRecommendedPrice(2000, 0.40);

        $this->assertSame(3333.33, $recommended);
    }

    public function test_package_hpp_sums_unit_hpp_times_quantity_plus_packaging_and_additional(): void
    {
        $hppTotal = $this->service->calculatePackageHpp(2000, 5, 1500, 500);

        $this->assertSame(12000.0, $hppTotal);
    }

    public function test_pack_of_four_is_rejected_by_calculator_and_model(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculatePackageHpp(2000, 4, 1000, 0);
    }

    public function test_product_package_model_forbids_quantity_four(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ProductPackage::create([
            'name' => 'Isi 4',
            'quantity' => 4,
            'allow_mix' => true,
        ]);
    }

    public function test_target_margin_hundred_percent_or_more_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->calculateRecommendedPrice(2000, 1.0);
    }

    public function test_mix_hpp_calculation_validates_composition_and_sums_costs(): void
    {
        $choc = Product::create(['name' => 'Bolen isi cokelat', 'base_hpp' => 2000, 'is_active' => true, 'sort_order' => 1]);
        $chocoCheese = Product::create(['name' => 'Bolen cokelat keju', 'base_hpp' => 2500, 'is_active' => true, 'sort_order' => 2]);
        $cheese = Product::create(['name' => 'Bolen keju', 'base_hpp' => 2400, 'is_active' => true, 'sort_order' => 3]);

        $pack5 = ProductPackage::create([
            'name' => 'Isi 5',
            'quantity' => 5,
            'allow_mix' => true,
            'default_packaging_cost' => 1500,
            'default_additional_cost' => 500,
            'mix_target_margin' => 0.25,
            'mix_selling_price' => 20000,
        ]);

        // Composition: 2*2000 + 2*2500 + 1*2400 = 4000 + 5000 + 2400 = 11400
        // Total HPP = 11400 + 1500 + 500 = 13400
        // Recommended at 25% margin = 13400 / 0.75 = 17866.67
        $result = $this->service->calculateMixHpp($pack5, [
            $choc->id => 2,
            $chocoCheese->id => 2,
            $cheese->id => 1,
        ]);

        $this->assertSame(5, $result['total_pieces']);
        $this->assertSame(11400.0, $result['items_hpp']);
        $this->assertSame(13400.0, $result['hpp_total']);
        $this->assertSame(17866.67, $result['recommended_price']);
        $this->assertSame(20000.0, $result['configured_selling_price']);
    }

    public function test_mix_hpp_rejects_mismatched_total_quantity(): void
    {
        $choc = Product::create(['name' => 'Bolen isi cokelat', 'base_hpp' => 2000, 'is_active' => true, 'sort_order' => 1]);
        $pack5 = ProductPackage::create(['name' => 'Isi 5', 'quantity' => 5, 'allow_mix' => true]);

        $this->expectException(InvalidArgumentException::class);
        $this->service->calculateMixHpp($pack5, [$choc->id => 4]);
    }
}
