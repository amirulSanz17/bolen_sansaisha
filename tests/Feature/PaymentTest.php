<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
    }

    public function test_staff_can_record_a_dp_and_later_settle_the_balance(): void
    {
        $order = Order::factory()->create(['user_id' => $this->staff->id]);

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'payment',
            'amount' => '250.00',
            'payment_method' => 'transfer',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame('250.00', $order->amount_paid);
        $this->assertSame('750.00', $order->amount_due);
        $this->assertSame('dp_sebagian', $order->payment_status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_type' => 'dp',
            'payment_method' => 'transfer',
            'amount' => '250.00',
        ]);

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'payment',
            'amount' => '750.00',
            'payment_method' => 'qris',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame('1000.00', $order->amount_paid);
        $this->assertSame('0.00', $order->amount_due);
        $this->assertSame('lunas', $order->payment_status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_type' => 'pelunasan',
            'payment_method' => 'qris',
            'amount' => '750.00',
        ]);
    }

    public function test_refunds_cannot_exceed_net_payments_and_update_the_balance(): void
    {
        $order = Order::factory()->create(['user_id' => $this->staff->id]);

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'payment',
            'amount' => '600.00',
            'payment_method' => 'tunai',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'refund',
            'amount' => '600.01',
            'payment_method' => 'tunai',
            'payment_date' => now()->toDateString(),
            'notes' => 'Pengembalian dana',
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('600.00', $order->fresh()->amount_paid);

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'refund',
            'amount' => '200.00',
            'payment_method' => 'transfer',
            'payment_date' => now()->toDateString(),
            'notes' => 'Pengembalian sebagian',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('400.00', $order->amount_paid);
        $this->assertSame('600.00', $order->amount_due);
        $this->assertSame('dp_sebagian', $order->payment_status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_type' => 'refund',
            'amount' => '200.00',
        ]);
    }

    public function test_cancellation_does_not_refund_automatically_and_refund_is_explicit(): void
    {
        $order = Order::factory()->create(['user_id' => $this->staff->id]);

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'payment',
            'amount' => '400.00',
            'payment_method' => 'tunai',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($this->staff)->patch(route('orders.update-status', $order), [
            'status' => 'dibatalkan',
            'notes' => 'Pesanan dibatalkan pelanggan',
        ])->assertRedirect();

        $this->assertDatabaseCount('payments', 1);

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'payment',
            'amount' => '100.00',
            'payment_method' => 'tunai',
            'payment_date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'refund',
            'amount' => '400.00',
            'payment_method' => 'tunai',
            'payment_date' => now()->toDateString(),
            'notes' => 'Refund pesanan batal',
        ])->assertRedirect();

        $this->assertDatabaseCount('payments', 2);
        $this->assertSame('refund', $order->fresh()->payment_status);
        $this->assertSame('0.00', $order->fresh()->amount_paid);
    }

    public function test_refund_requires_a_reason_and_does_not_write_a_payment_without_one(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->staff->id,
            'amount_paid' => '500.00',
            'amount_due' => '500.00',
            'payment_status' => 'dp_sebagian',
        ]);
        Payment::factory()->for($order)->create([
            'user_id' => $this->staff->id,
            'amount' => '500.00',
        ]);

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'refund',
            'amount' => '100.00',
            'payment_method' => 'tunai',
            'payment_date' => now()->toDateString(),
        ])->assertSessionHasErrors('notes');

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('500.00', $order->fresh()->amount_paid);
    }

    public function test_guests_cannot_record_payments(): void
    {
        $order = Order::factory()->create(['user_id' => $this->staff->id]);

        $this->post(route('payments.store', $order), [
            'transaction_type' => 'payment',
            'amount' => '100.00',
            'payment_method' => 'tunai',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_staff_can_open_receivables_and_print_receipt_views(): void
    {
        $order = Order::factory()->create(['user_id' => $this->staff->id]);

        $this->actingAs($this->staff)
            ->get(route('payments.receivables'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Receivables')
                ->where('orders.data.0.order_number', $order->order_number)
                ->where('totalReceivable', 1000)
                ->where('receivableCount', 1)
            );

        $this->actingAs($this->staff)
            ->get(route('orders.receipt', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Receipt')
                ->where('order.order_number', $order->order_number)
            );
    }

    public function test_fully_refunded_active_orders_remain_in_receivables_and_dashboard_totals(): void
    {
        $order = Order::factory()->create(['user_id' => $this->staff->id]);

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'payment',
            'amount' => '1000.00',
            'payment_method' => 'tunai',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($this->staff)->post(route('payments.store', $order), [
            'transaction_type' => 'refund',
            'amount' => '1000.00',
            'payment_method' => 'tunai',
            'payment_date' => now()->toDateString(),
            'notes' => 'Refund penuh',
        ])->assertRedirect();

        $this->assertSame('refund', $order->fresh()->payment_status);
        $this->assertSame('1000.00', $order->fresh()->amount_due);

        $this->actingAs($this->staff)
            ->get(route('payments.receivables'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Receivables')
                ->where('orders.data.0.id', $order->id)
                ->where('totalReceivable', 1000)
                ->where('receivableCount', 1)
            );

        $this->actingAs($this->staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('operationalSummary.totalReceivable', 1000)
            );
    }
}
