<?php

namespace App\Http\Controllers;

use App\Models\InternalNotification;
use App\Services\InternalNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request, InternalNotificationService $notifications): Response
    {
        $notifications->syncScheduledNotifications();

        $items = $request->user()
            ->internalNotifications()
            ->with('order:id,order_number')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (InternalNotification $notification): array => [
                'id' => $notification->id,
                'title' => $notification->title,
                'summary' => $notification->summary,
                'event_type' => $notification->event_type,
                'priority' => $notification->priority,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at->toIso8601String(),
                'order_number' => $notification->order?->order_number,
                'order_url' => $notification->order_id ? route('orders.show', $notification->order_id) : null,
            ]);

        return Inertia::render('Notifications/Index', ['notifications' => $items]);
    }

    public function markAsRead(Request $request, InternalNotification $internalNotification): RedirectResponse
    {
        $ownedNotification = $request->user()
            ->internalNotifications()
            ->findOrFail($internalNotification->id);

        if ($ownedNotification->read_at === null) {
            $ownedNotification->update(['read_at' => now()]);
        }

        return back();
    }
}
