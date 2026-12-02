<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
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
        $this->actingAs($this->owner)
            ->get('/owner/pricing')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Owner/Pricing/Index')
                ->has('products', 5)
                ->has('packages', 5)
                ->has('prices', 25)
            );
    }

    public function test_staff_cannot_access_owner_product_or_pricing_endpoints(): void
    {
        $product = Product::first();
        $package = ProductPackage::first();

        $this->actingAs($this->staff)->get('/owner/products')->assertStatus(403);
        $this->actingAs($this->staff)->get('/owner/pricing')->assertStatus(403);

        $this->actingAs($this->staff)->post('/owner/products', [
            'name' => 'Varian Ilegal',
            'is_active' => true,
        ])->assertStatus(403);

        $this->actingAs($this->staff)->put("/owner/pricing/{$product->id}/{$package->id}", [
            'selling_price' => 3500,
            'is_active' => true,
        ])->assertStatus(403);
    }

    public function test_owner_cannot_create_package_with_quantity_four(): void
    {
        $response = $this->actingAs($this->owner)->post('/owner/packages', [
            'name' => 'Isi 4',
            'quantity' => 4,
            'allow_mix' => true,
            'mix_selling_price' => 10000,
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('quantity');
        $this->assertDatabaseMissing('product_packages', ['quantity' => 4]);
    }

    public function test_owner_can_set_a_manual_mix_price_and_disabling_mix_clears_it(): void
    {
        $package = ProductPackage::where('quantity', 5)->firstOrFail();

        $this->actingAs($this->owner)->put("/owner/packages/{$package->id}", [
            'name' => $package->name,
            'quantity' => $package->quantity,
            'allow_mix' => true,
            'mix_selling_price' => '25000.00',
            'is_active' => true,
            'sort_order' => $package->sort_order,
        ])->assertRedirect();

        $this->assertSame('25000.00', $package->fresh()->mix_selling_price);

        $this->actingAs($this->owner)->put("/owner/packages/{$package->id}", [
            'name' => $package->name,
            'quantity' => $package->quantity,
            'allow_mix' => false,
            'mix_selling_price' => '25000.00',
            'is_active' => true,
            'sort_order' => $package->sort_order,
        ])->assertRedirect();

        $this->assertNull($package->fresh()->mix_selling_price);
    }

    public function test_owner_can_set_a_manual_variant_price(): void
    {
        $product = Product::first();
        $satuan = ProductPackage::where('quantity', 1)->first();

        $this->actingAs($this->owner)->put("/owner/pricing/{$product->id}/{$satuan->id}", [
            'selling_price' => '3500.00',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('product_prices', [
            'product_id' => $product->id,
            'package_id' => $satuan->id,
            'selling_price' => 3500.00,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'price.updated',
            'user_id' => $this->owner->id,
        ]);
    }

    public function test_owner_can_update_product_details_without_changing_manual_prices(): void
    {
        $product = Product::first();
        $package = ProductPackage::where('quantity', 1)->first();
        ProductPrice::query()
            ->where('product_id', $product->id)
            ->where('package_id', $package->id)
            ->update(['selling_price' => 3500]);

        $this->actingAs($this->owner)->put("/owner/products/{$product->id}", [
            'name' => $product->name,
            'description' => 'Diperbarui',
            'is_active' => true,
            'sort_order' => 1,
        ])->assertRedirect(route('owner.products.index'));

        $this->assertSame(
            '3500.00',
            ProductPrice::query()
                ->where('product_id', $product->id)
                ->where('package_id', $package->id)
                ->value('selling_price')
        );
    }
}
