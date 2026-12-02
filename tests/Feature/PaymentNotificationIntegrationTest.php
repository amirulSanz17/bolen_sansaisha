<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Models\User;
use App\Services\InternalNotificationService;
use Database\Seeders\ProductSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PaymentNotificationIntegrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_committed_pos_order_notifies_configured_recipients_about_new_order_and_balance(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $this->seed(ProductSeeder::class);
        $product = Product::query()->firstOrFail();
        $package = ProductPackage::query()->where('quantity', 1)->firstOrFail();
        $product->update(['base_hpp' => 2000]);
        ProductPrice::query()
            ->where('product_id', $product->id)
            ->where('package_id', $package->id)
            ->update([
                'hpp_per_unit' => 2000,
                'hpp_total' => 2000,
                'selling_price' => 4000,
            ]);

        $this->actingAs($staff)
            ->post(route('pos.store'), [
                'type' => 'pos',
                'delivery_method' => 'pickup',
                'items' => [[
                    'product_id' => $product->id,
                    'package_id' => $package->id,
                    'is_mix' => false,
                    'quantity' => 1,
                ]],
            ])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertDatabaseCount('internal_notifications', 4);
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $owner->id,
            'order_id' => $order->id,
            'event_type' => 'new_order',
        ]);
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $staff->id,
            'order_id' => $order->id,
            'event_type' => 'unpaid_balance',
        ]);
    }

    public function test_committed_payment_notifies_each_configured_recipient(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $order = Order::factory()->create(['user_id' => $staff->id]);

        $this->actingAs($staff)
            ->post(route('payments.store', $order), [
                'transaction_type' => 'payment',
                'amount' => '1000.00',
                'payment_method' => 'transfer',
                'payment_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('orders.show', $order));

        $this->assertDatabaseCount('internal_notifications', 2);
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $owner->id,
            'order_id' => $order->id,
            'event_type' => 'payment_refund_recorded',
            'title' => 'Pembayaran dicatat',
        ]);
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $staff->id,
            'order_id' => $order->id,
            'event_type' => 'payment_refund_recorded',
        ]);
    }

    public function test_payment_is_committed_when_notification_storage_fails(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $order = Order::factory()->create(['user_id' => $staff->id]);
        $this->mock(InternalNotificationService::class)
            ->shouldReceive('recordPaymentRecorded')
            ->once()
            ->andThrow(new QueryException(
                'sqlite',
                'insert into internal_notifications',
                [],
                new \PDOException('Notification storage unavailable.')
            ));
        Log::shouldReceive('error')->once();

        $this->actingAs($staff)
            ->post(route('payments.store', $order), [
                'transaction_type' => 'payment',
                'amount' => '500.00',
                'payment_method' => 'tunai',
                'payment_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('orders.show', $order));

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('internal_notifications', 0);
        $this->assertSame('500.00', $order->fresh()->amount_paid);
    }
}
