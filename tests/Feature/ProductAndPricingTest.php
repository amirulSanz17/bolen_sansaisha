<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAndPricingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);

        $this->owner = User::factory()->owner()->create(['is_active' => true]);
        $this->staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
    }

    public function test_seeder_creates_five_variants_and_five_packages_without_pack_of_four(): void
    {
        $this->assertDatabaseCount('products', 5);
        $this->assertDatabaseCount('product_packages', 5);
        $this->assertDatabaseCount('product_prices', 25);
        $this->assertDatabaseMissing('product_packages', ['quantity' => 4]);
    }

    public function test_owner_can_access_products_and_pricing_pages(): void
    {
        $this->actingAs($this->owner)->get('/owner/products')->assertStatus(200);
        $this->actingAs($this->owner)->get('/owner/pricing')->assertStatus(200);
    }

    public function test_staff_cannot_access_owner_product_or_pricing_endpoints(): void
    {
        $product = Product::first();
        $package = ProductPackage::first();

        $this->actingAs($this->staff)->get('/owner/products')->assertStatus(403);
        $this->actingAs($this->staff)->get('/owner/pricing')->assertStatus(403);

        $this->actingAs($this->staff)->post('/owner/products', [
            'name' => 'Varian Ilegal',
            'base_hpp' => 2000,
            'is_active' => true,
        ])->assertStatus(403);

        $this->actingAs($this->staff)->put("/owner/pricing/{$product->id}/{$package->id}", [
            'hpp_per_unit' => 2000,
            'packaging_cost' => 500,
            'additional_cost' => 0,
            'target_margin_percent' => 30,
            'is_manual_price' => false,
            'is_active' => true,
        ])->assertStatus(403);

        $this->actingAs($this->staff)->postJson('/owner/pricing/simulate-mix', [
            'package_id' => $package->id,
            'composition' => [$product->id => 1],
        ])->assertStatus(403);
    }

    public function test_owner_cannot_create_package_with_quantity_four(): void
    {
        $response = $this->actingAs($this->owner)->post('/owner/packages', [
            'name' => 'Isi 4',
            'quantity' => 4,
            'allow_mix' => true,
            'default_packaging_cost' => 1000,
            'default_additional_cost' => 0,
            'mix_target_margin_percent' => 30,
            'is_mix_manual_price' => false,
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('quantity');
        $this->assertDatabaseMissing('product_packages', ['quantity' => 4]);
    }

    public function test_owner_can_set_recommended_price_and_manual_override(): void
    {
        $product = Product::first();
        $satuan = ProductPackage::where('quantity', 1)->first();

        // Recommended mode: HPP 2000, margin 40% => 3333.33
        $this->actingAs($this->owner)->put("/owner/pricing/{$product->id}/{$satuan->id}", [
            'hpp_per_unit' => 2000,
            'packaging_cost' => 0,
            'additional_cost' => 0,
            'target_margin_percent' => 40,
            'is_manual_price' => false,
            'selling_price' => 0,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('product_prices', [
            'product_id' => $product->id,
            'package_id' => $satuan->id,
            'hpp_total' => 2000.00,
            'recommended_price' => 3333.33,
            'selling_price' => 3333.33,
            'is_manual_price' => false,
        ]);

        // Manual override mode: selling_price = 3500 while keeping recommended_price = 3333.33
        $this->actingAs($this->owner)->put("/owner/pricing/{$product->id}/{$satuan->id}", [
            'hpp_per_unit' => 2000,
            'packaging_cost' => 0,
            'additional_cost' => 0,
            'target_margin_percent' => 40,
            'is_manual_price' => true,
            'selling_price' => 3500,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('product_prices', [
            'product_id' => $product->id,
            'package_id' => $satuan->id,
            'recommended_price' => 3333.33,
            'selling_price' => 3500.00,
            'is_manual_price' => true,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'price.updated',
            'user_id' => $this->owner->id,
        ]);
    }

    public function test_owner_can_update_product_base_hpp_and_sync_prices(): void
    {
        $product = Product::first();

        $this->actingAs($this->owner)->put("/owner/products/{$product->id}", [
            'name' => $product->name,
            'description' => 'Diperbarui',
            'base_hpp' => 2000,
            'is_active' => true,
            'sort_order' => 1,
            'sync_prices' => true,
        ])->assertRedirect(route('owner.products.index'));

        $satuan = ProductPackage::where('quantity', 1)->first();
        $price = ProductPrice::where('product_id', $product->id)->where('package_id', $satuan->id)->first();

        $this->assertEquals(2000.00, (float) $price->hpp_total);
        // Default seeded target_margin is 0.3000 => 2000 / 0.7 = 2857.14
        $this->assertEquals(2857.14, (float) $price->recommended_price);
    }

    public function test_mix_simulation_endpoint_validates_composition_and_returns_breakdown(): void
    {
        $products = Product::orderBy('id')->get();
        foreach ($products as $p) {
            $p->update(['base_hpp' => 2000]);
        }

        $pack5 = ProductPackage::where('quantity', 5)->first();

        // Invalid total (4 pcs != 5)
        $this->actingAs($this->owner)->postJson('/owner/pricing/simulate-mix', [
            'package_id' => $pack5->id,
            'composition' => [
                $products[0]->id => 2,
                $products[1]->id => 2,
            ],
        ])->assertStatus(422);

        // Valid total (5 pcs == 5)
        $response = $this->actingAs($this->owner)->postJson('/owner/pricing/simulate-mix', [
            'package_id' => $pack5->id,
            'composition' => [
                $products[0]->id => 2,
                $products[1]->id => 1,
                $products[2]->id => 1,
                $products[3]->id => 1,
            ],
            'packaging_cost' => 1000,
            'additional_cost' => 500,
            'target_margin_percent' => 40,
        ]);

        // 5 * 2000 + 1000 + 500 = 11500; 11500 / 0.6 = 19166.67
        $response->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'data' => [
                    'total_pieces' => 5,
                    'items_hpp' => 10000,
                    'hpp_total' => 11500,
                    'recommended_price' => 19166.67,
                ],
            ]);
    }
}
