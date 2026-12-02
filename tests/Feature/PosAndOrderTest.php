<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PosAndOrderTest extends TestCase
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

        // Configure HPP and prices for tests
        $products = Product::orderBy('id')->get();
        foreach ($products as $product) {
            $product->update(['base_hpp' => 2000]);
        }

        $satuan = ProductPackage::where('quantity', 1)->first();
        $pack5 = ProductPackage::where('quantity', 5)->first();
        $pack5->update([
            'default_packaging_cost' => 1500,
            'default_additional_cost' => 500,
            'mix_selling_price' => 25000,
        ]);

        foreach ($products as $product) {
            ProductPrice::where('product_id', $product->id)
                ->where('package_id', $satuan->id)
                ->update([
                    'hpp_per_unit' => 2000,
                    'hpp_total' => 2000,
                    'recommended_price' => 3333.33,
                    'selling_price' => 4000,
                ]);

            ProductPrice::where('product_id', $product->id)
                ->where('package_id', $pack5->id)
                ->update([
                    'hpp_per_unit' => 2000,
                    'packaging_cost' => 1500,
                    'additional_cost' => 500,
                    'hpp_total' => 12000,
                    'recommended_price' => 20000,
                    'selling_price' => 22000,
                ]);
        }
    }

    public function test_staff_can_create_customer_and_quick_json_customer(): void
    {
        $this->actingAs($this->staff)->post('/customers', [
            'name' => 'Ibu Ani',
            'phone' => '08123456789',
            'address' => 'Jl. Melati No. 10',
        ])->assertRedirect();

        $this->assertDatabaseHas('customers', ['name' => 'Ibu Ani']);
        $this->assertDatabaseHas('customer_addresses', ['address' => 'Jl. Melati No. 10']);

        $this->actingAs($this->staff)->postJson('/customers', [
            'name' => 'Pak Budi',
            'phone' => '08198765432',
        ])->assertStatus(201)->assertJsonPath('customer.name', 'Pak Budi');
    }

    public function test_staff_can_create_walkin_pos_transaction_with_snapshots(): void
    {
        $product = Product::first();
        $satuan = ProductPackage::where('quantity', 1)->first();

        $response = $this->actingAs($this->staff)->post('/pos', [
            'type' => 'pos',
            'customer_id' => null,
            'delivery_method' => 'pickup',
            'discount' => 1000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'package_id' => $satuan->id,
                    'is_mix' => false,
                    'quantity' => 3,
                ],
            ],
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('orders.show', $order->id));

        $this->assertSame('pos', $order->type);
        $this->assertSame('selesai', $order->status);
        $this->assertEquals(12000.00, (float) $order->subtotal);
        $this->assertEquals(1000.00, (float) $order->discount);
        $this->assertEquals(11000.00, (float) $order->total_amount);
        $this->assertEquals(11000.00, (float) $order->amount_due);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'unit_price_snapshot' => 4000.00,
            'hpp_snapshot' => 2000.00,
            'subtotal' => 12000.00,
        ]);

        $this->assertDatabaseHas('deliveries', [
            'order_id' => $order->id,
            'delivery_status' => 'selesai',
        ]);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'new_status' => 'selesai',
        ]);
    }

    public function test_pos_can_record_a_partial_payment_atomically_with_the_order(): void
    {
        $product = Product::first();
        $satuan = ProductPackage::where('quantity', 1)->first();

        $this->actingAs($this->staff)->post('/pos', [
            'type' => 'pos',
            'delivery_method' => 'pickup',
            'initial_payment_amount' => '1500.00',
            'initial_payment_method' => 'qris',
            'items' => [
                [
                    'product_id' => $product->id,
                    'package_id' => $satuan->id,
                    'is_mix' => false,
                    'quantity' => 1,
                ],
            ],
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('1500.00', $order->amount_paid);
        $this->assertSame('2500.00', $order->amount_due);
        $this->assertSame('dp_sebagian', $order->payment_status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_type' => 'dp',
            'payment_method' => 'qris',
            'amount' => '1500.00',
        ]);
    }

    public function test_pos_rejects_an_initial_payment_above_the_order_total_without_saving_partial_data(): void
    {
        $product = Product::first();
        $satuan = ProductPackage::where('quantity', 1)->first();

        $this->actingAs($this->staff)->post('/pos', [
            'type' => 'pos',
            'delivery_method' => 'pickup',
            'initial_payment_amount' => '4000.01',
            'initial_payment_method' => 'tunai',
            'items' => [
                [
                    'product_id' => $product->id,
                    'package_id' => $satuan->id,
                    'is_mix' => false,
                    'quantity' => 1,
                ],
            ],
        ])->assertSessionHasErrors('initial_payment_amount');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_po_requires_customer_and_delivery_date(): void
    {
        $product = Product::first();
        $satuan = ProductPackage::where('quantity', 1)->first();

        $response = $this->actingAs($this->staff)->post('/orders', [
            'type' => 'po',
            'customer_id' => null,
            'delivery_date' => null,
            'delivery_method' => 'pickup',
            'items' => [
                [
                    'product_id' => $product->id,
                    'package_id' => $satuan->id,
                    'is_mix' => false,
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['customer_id', 'delivery_date']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_staff_can_create_po_with_validated_mix_package_and_edit_mix_with_history(): void
    {
        $customer = Customer::create(['name' => 'Ibu Sari', 'phone' => '0811223344']);
        $products = Product::orderBy('id')->get();
        $pack5 = ProductPackage::where('quantity', 5)->first();

        // Invalid mix composition (4 != 5) must fail
        $this->actingAs($this->staff)->post('/orders', [
            'type' => 'po',
            'customer_id' => $customer->id,
            'delivery_date' => '2026-12-10',
            'delivery_method' => 'pickup',
            'items' => [
                [
                    'product_id' => null,
                    'package_id' => $pack5->id,
                    'is_mix' => true,
                    'quantity' => 1,
                    'mix_composition' => [
                        $products[0]->id => 2,
                        $products[1]->id => 2,
                    ],
                ],
            ],
        ])->assertSessionHasErrors('items');

        // Valid mix composition (5 == 5)
        $this->actingAs($this->staff)->post('/orders', [
            'type' => 'po',
            'customer_id' => $customer->id,
            'delivery_date' => '2026-12-10',
            'delivery_method' => 'delivery',
            'delivery_address' => 'Jl. Sudirman No. 5',
            'items' => [
                [
                    'product_id' => null,
                    'package_id' => $pack5->id,
                    'is_mix' => true,
                    'quantity' => 2,
                    'mix_composition' => [
                        $products[0]->id => 2,
                        $products[1]->id => 1,
                        $products[2]->id => 1,
                        $products[3]->id => 1,
                    ],
                ],
            ],
        ])->assertRedirect();

        $order = Order::first();
        $this->assertSame('po', $order->type);
        $this->assertSame('pending', $order->status);
        // 2 * 25000 = 50000
        $this->assertEquals(50000.00, (float) $order->total_amount);

        // HPP mix = 5*2000 + 1500 + 500 = 12000
        $item = $order->items()->first();
        $this->assertEquals(12000.00, (float) $item->hpp_snapshot);
        $this->assertCount(4, $item->mixItems);

        // Update status to dikonfirmasi, then edit mix composition
        $this->actingAs($this->staff)->patch("/orders/{$order->id}/status", [
            'status' => 'dikonfirmasi',
            'notes' => 'DP diterima via WA',
        ])->assertRedirect();

        $this->actingAs($this->staff)->put("/orders/{$order->id}/items/{$item->id}/mix", [
            'mix_composition' => [
                $products[0]->id => 3,
                $products[1]->id => 2,
            ],
            'notes' => 'Pelanggan minta tanpa keju',
        ])->assertRedirect();

        $this->assertCount(2, $item->fresh('mixItems')->mixItems);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'notes' => 'Perubahan komposisi Isi 5: [2x Bolen isi cokelat, 1x Bolen cokelat keju, 1x Bolen keju, 1x Bolen cokelat tanpa pisang] -> [3x Bolen isi cokelat, 2x Bolen cokelat keju] (Pelanggan minta tanpa keju)',
        ]);
    }

    public function test_staff_cannot_see_hpp_snapshots_on_order_show_while_owner_can(): void
    {
        $product = Product::first();
        $satuan = ProductPackage::where('quantity', 1)->first();

        $this->actingAs($this->staff)->post('/pos', [
            'type' => 'pos',
            'delivery_method' => 'pickup',
            'items' => [
                [
                    'product_id' => $product->id,
                    'package_id' => $satuan->id,
                    'is_mix' => false,
                    'quantity' => 1,
                ],
            ],
        ]);

        $order = Order::first();

        $this->actingAs($this->staff)
            ->get("/orders/{$order->id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Show')
                ->where('canViewHpp', false)
                ->missing('order.items.0.hpp_snapshot')
            );

        $this->actingAs($this->owner)
            ->get("/orders/{$order->id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Show')
                ->where('canViewHpp', true)
                ->has('order.items.0.hpp_snapshot')
            );
    }

    public function test_orders_can_be_filtered_and_cancelled_orders_cannot_be_reactivated(): void
    {
        $customer = Customer::create(['name' => 'Pak Hendra']);
        $product = Product::first();
        $satuan = ProductPackage::where('quantity', 1)->first();

        $this->actingAs($this->staff)->post('/orders', [
            'type' => 'po',
            'customer_id' => $customer->id,
            'delivery_date' => '2026-12-15',
            'delivery_method' => 'pickup',
            'items' => [
                ['product_id' => $product->id, 'package_id' => $satuan->id, 'is_mix' => false, 'quantity' => 1],
            ],
        ]);

        $order = Order::first();

        $this->actingAs($this->staff)->get('/orders?type=po&status=pending&search=Hendra')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders.data', 1)
            );

        $this->actingAs($this->staff)->patch("/orders/{$order->id}/status", [
            'status' => 'dibatalkan',
            'notes' => 'Batal oleh pelanggan',
        ]);

        $this->actingAs($this->staff)->patch("/orders/{$order->id}/status", [
            'status' => 'diproses',
        ])->assertSessionHas('error');

        $this->assertSame('dibatalkan', $order->fresh()->status);
    }
}
