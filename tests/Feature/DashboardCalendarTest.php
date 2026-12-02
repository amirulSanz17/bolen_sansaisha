<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_summarizes_scheduled_and_financial_activity_for_the_business_day(): void
    {
        $this->freezeBusinessTime();
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        $completedOrder = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => $today,
            'status' => 'selesai',
            'total_amount' => '1250.00',
            'amount_due' => '0.00',
        ]);
        Delivery::create([
            'order_id' => $completedOrder->id,
            'delivery_status' => 'selesai',
            'delivered_at' => now(),
        ]);

        $tomorrowOrder = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => $tomorrow,
        ]);
        Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
        ]);
        $overdueOrder = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => now()->subDay()->toDateString(),
        ]);
        $readyOrder = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => now()->addDays(4)->toDateString(),
            'status' => 'siap',
        ]);
        Delivery::create([
            'order_id' => $readyOrder->id,
            'delivery_status' => 'siap',
        ]);
        Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => $today,
            'status' => 'dibatalkan',
        ]);
        Payment::factory()->for($completedOrder)->create([
            'payment_type' => 'dp',
            'amount' => '1000.00',
            'payment_date' => $today,
        ]);
        Payment::factory()->for($completedOrder)->create([
            'payment_type' => 'refund',
            'amount' => '200.00',
            'payment_date' => $today,
        ]);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('todayDate', $today)
                ->where('operationalSummary.todayOrders', 1)
                ->where('operationalSummary.tomorrowOrders', 1)
                ->where('operationalSummary.nextSevenDaysOrders', 3)
                ->where('operationalSummary.overdueOrders', 1)
                ->where('operationalSummary.readyOrders', 1)
                ->where('operationalSummary.todayRevenue', 1250)
                ->where('operationalSummary.todayPaymentsReceived', 1000)
                ->where('operationalSummary.reminders.0.id', $overdueOrder->id)
                ->where('operationalSummary.reminders.0.kind', 'overdue')
                ->where('operationalSummary.reminders.1.id', $tomorrowOrder->id)
                ->where('operationalSummary.reminders.2.id', $readyOrder->id)
                ->has('operationalSummary.reminders', 3)
            );
    }

    public function test_month_calendar_shows_active_orders_in_their_delivery_dates(): void
    {
        $this->freezeBusinessTime();
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $order = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-15',
        ]);
        Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-15',
            'status' => 'dibatalkan',
        ]);
        Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2027-01-15',
        ]);

        $this->actingAs($staff)
            ->get(route('calendar.index', ['view' => 'month', 'date' => '2026-12-15']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Calendar/Index')
                ->where('view', 'month')
                ->where('selectedDate', '2026-12-15')
                ->where('days.15.date', '2026-12-15')
                ->where('days.15.orders.0.id', $order->id)
                ->has('days', 35)
            );
    }

    public function test_week_calendar_contains_seven_days_starting_on_monday(): void
    {
        $this->freezeBusinessTime();
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($staff)
            ->get(route('calendar.index', ['view' => 'week', 'date' => '2026-12-16']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Calendar/Index')
                ->where('view', 'week')
                ->where('days.0.date', '2026-12-14')
                ->where('days.6.date', '2026-12-20')
                ->has('days', 7)
            );
    }

    public function test_day_calendar_shows_orders_for_only_the_selected_date(): void
    {
        $this->freezeBusinessTime();
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $order = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-16',
        ]);
        Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-17',
        ]);

        $this->actingAs($staff)
            ->get(route('calendar.index', ['view' => 'day', 'date' => '2026-12-16']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Calendar/Index')
                ->where('view', 'day')
                ->where('days.0.date', '2026-12-16')
                ->where('days.0.orders.0.id', $order->id)
                ->has('days', 1)
            );
    }

    public function test_month_navigation_handles_the_end_of_long_months_without_skipping_a_month(): void
    {
        $this->freezeBusinessTime();
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($staff)
            ->get(route('calendar.index', ['view' => 'month', 'date' => '2026-01-31']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('previousDate', '2025-12-01')
                ->where('nextDate', '2026-02-01')
            );
    }

    public function test_guests_are_redirected_to_login_from_calendar(): void
    {
        $this->freezeBusinessTime();

        $this->get(route('calendar.index'))->assertRedirect(route('login'));
    }

    private function freezeBusinessTime(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 10:00:00', 'Asia/Jakarta'));
    }
}
