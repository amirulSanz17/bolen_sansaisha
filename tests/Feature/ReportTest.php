<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_report_counts_delivered_revenue_and_period_payments_without_out_of_scope_metrics(): void
    {
        $owner = User::factory()->owner()->create(['is_active' => true]);
        $deliveredOrder = Order::factory()->create([
            'user_id' => $owner->id,
            'status' => 'selesai',
            'total_amount' => '500.00',
        ]);
        $deliveredOrder->delivery()->create([
            'delivery_method' => 'pickup',
            'delivery_status' => 'selesai',
            'delivered_at' => '2026-03-10 10:00:00',
        ]);

        Payment::factory()->for($deliveredOrder)->create([
            'user_id' => $owner->id,
            'payment_type' => 'dp',
            'amount' => '400.00',
            'payment_date' => '2026-03-10',
        ]);
        Payment::factory()->for($deliveredOrder)->create([
            'user_id' => $owner->id,
            'payment_type' => 'refund',
            'amount' => '50.00',
            'payment_date' => '2026-03-11',
        ]);

        $outsideOrder = Order::factory()->create([
            'user_id' => $owner->id,
            'status' => 'selesai',
            'total_amount' => '900.00',
        ]);
        $outsideOrder->delivery()->create([
            'delivery_method' => 'pickup',
            'delivery_status' => 'selesai',
            'delivered_at' => '2026-04-01 10:00:00',
        ]);

        $this->actingAs($owner)
            ->get(route('owner.reports.index', [
                'period' => 'custom',
                'start_date' => '2026-03-01',
                'end_date' => '2026-03-31',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Owner/Reports/Index')
                ->where('summary.revenue', 500)
                ->where('summary.deliveredOrderCount', 1)
                ->where('summary.receivedPayments', 400)
                ->where('summary.refundedPayments', 50)
                ->where('summary.netPayments', 350)
                ->missing('summary.costOfGoods')
                ->missing('summary.currentReceivables')
                ->missing('summary.operatingExpenses')
                ->missing('expenseCategories')
                ->where('periodStart', '2026-03-01')
                ->where('periodEnd', '2026-03-31')
            );
    }
}
