<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\InternalNotification;
use App\Models\NotificationSetting;
use App\Models\Order;
use App\Models\User;
use App\Services\InternalNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_creates_deduplicated_scheduled_notifications_for_active_recipients(): void
    {
        $this->travelTo('2026-12-02 10:00:00');
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $inactiveStaff = User::factory()->create(['role' => 'staff', 'is_active' => false]);
        NotificationSetting::current();

        $tomorrowOrder = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-03',
            'delivery_time' => null,
            'amount_due' => '0.00',
        ]);
        $dueSoonOrder = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-02',
            'delivery_time' => '10:30:00',
            'amount_due' => '0.00',
        ]);
        $overdueOrder = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-02',
            'delivery_time' => '09:00:00',
            'amount_due' => '0.00',
        ]);
        $orderWithoutDeliveryTime = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-02',
            'delivery_time' => null,
            'amount_due' => '0.00',
        ]);
        $readyOrder = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-05',
            'status' => 'siap',
            'amount_due' => '0.00',
        ]);
        Delivery::create([
            'order_id' => $readyOrder->id,
            'delivery_status' => 'siap',
        ]);
        $unpaidOrder = Order::factory()->create([
            'user_id' => $staff->id,
            'delivery_date' => '2026-12-08',
            'amount_due' => '50.00',
        ]);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notificationSummary.unread_count', 5)
            );

        $this->assertDatabaseCount('internal_notifications', 10);
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $owner->id,
            'order_id' => $overdueOrder->id,
            'event_type' => 'order_overdue',
            'priority' => 'high',
        ]);
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $staff->id,
            'order_id' => $dueSoonOrder->id,
            'event_type' => 'order_due_soon',
            'priority' => 'normal',
        ]);
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $staff->id,
            'order_id' => $tomorrowOrder->id,
            'event_type' => 'h1_reminder',
        ]);
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $staff->id,
            'order_id' => $readyOrder->id,
            'event_type' => 'ready_for_pickup',
        ]);
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $staff->id,
            'order_id' => $unpaidOrder->id,
            'event_type' => 'unpaid_balance',
        ]);
        $this->assertDatabaseMissing('internal_notifications', [
            'order_id' => $orderWithoutDeliveryTime->id,
            'event_type' => 'order_due_soon',
        ]);
        $this->assertDatabaseMissing('internal_notifications', [
            'order_id' => $orderWithoutDeliveryTime->id,
            'event_type' => 'order_overdue',
        ]);
        $this->assertDatabaseMissing('internal_notifications', [
            'user_id' => $inactiveStaff->id,
        ]);

        $this->actingAs($owner)->get(route('notifications.index'))->assertOk();

        $this->assertDatabaseCount('internal_notifications', 10);
    }

    public function test_new_order_and_unpaid_balance_events_are_deduplicated_for_each_recipient(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $order = Order::factory()->create(['user_id' => $staff->id, 'amount_due' => '1000.00']);

        $notifications = app(InternalNotificationService::class);
        $notifications->recordOrderCreated($order->id);
        $notifications->recordOrderCreated($order->id);

        $this->assertDatabaseCount('internal_notifications', 4);
        $this->assertSame(2, InternalNotification::query()
            ->where('event_type', 'new_order')
            ->where('order_id', $order->id)
            ->count());
        $this->assertSame(2, InternalNotification::query()
            ->where('event_type', 'unpaid_balance')
            ->where('order_id', $order->id)
            ->count());
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $owner->id,
            'event_key' => "new_order:{$order->id}",
        ]);
    }

    public function test_users_can_read_only_their_own_notifications(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        NotificationSetting::current()->update(['triggers' => []]);
        $order = Order::factory()->create(['user_id' => $staff->id]);
        $ownersNotification = InternalNotification::factory()
            ->for($owner)
            ->for($order)
            ->create();
        $staffNotification = InternalNotification::factory()
            ->for($staff)
            ->for($order)
            ->create();

        $this->actingAs($owner)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('notifications.data', 1)
                ->where('notifications.data.0.id', $ownersNotification->id)
            );

        $this->actingAs($owner)
            ->patch(route('notifications.read', $ownersNotification))
            ->assertRedirect();

        $this->assertNotNull($ownersNotification->fresh()->read_at);

        $this->actingAs($owner)
            ->patch(route('notifications.read', $staffNotification))
            ->assertNotFound();
        $this->assertNull($staffNotification->fresh()->read_at);
    }

    public function test_only_owners_can_update_notification_settings_and_untrusted_fields_are_ignored(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($staff)
            ->get(route('owner.notification-settings.index'))
            ->assertForbidden();

        $this->actingAs($owner)
            ->put(route('owner.notification-settings.update'), [
                'triggers' => ['new_order', 'order_overdue'],
                'priority_mode' => 'mixed',
                'recipient_roles' => ['owner', 'staff'],
                'due_soon_hours' => 1,
                'updated_by' => $staff->id,
            ])
            ->assertRedirect();

        $settings = NotificationSetting::current()->fresh();
        $this->assertSame(['new_order', 'order_overdue'], $settings->triggers);
        $this->assertSame(['owner', 'staff'], $settings->recipient_roles);
        $this->assertSame($owner->id, $settings->updated_by);
    }

    public function test_invalid_notification_settings_are_rejected(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        $this->actingAs($owner)
            ->put(route('owner.notification-settings.update'), [
                'triggers' => ['unknown_trigger'],
                'priority_mode' => 'urgent',
                'recipient_roles' => [],
                'due_soon_hours' => 25,
            ])
            ->assertSessionHasErrors(['triggers.0', 'priority_mode', 'recipient_roles', 'due_soon_hours']);

        $this->assertDatabaseCount('notification_settings', 0);
    }
}
