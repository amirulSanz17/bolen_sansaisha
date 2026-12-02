<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Services\InternalNotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, InternalNotificationService $notifications): Response
    {
        $notifications->syncScheduledNotifications();

        $user = $request->user();
        $catalogSummary = null;

        if ($user->isOwner()) {
            $catalogSummary = [
                'activeProducts' => Product::query()->where('is_active', true)->count(),
                'activePackages' => ProductPackage::query()
                    ->where('is_active', true)
                    ->where('quantity', '!=', 4)
                    ->count(),
                'configuredPrices' => ProductPrice::query()->where('selling_price', '>', 0)->count(),
                'totalPriceSlots' => ProductPrice::query()->count(),
            ];
        }

        $today = CarbonImmutable::today();
        $tomorrow = $today->addDay();
        $nextSevenDays = $today->addDays(7);
        $activeOrders = Order::query()->whereNotIn('status', ['dibatalkan']);
        $readyOrders = Order::query()
            ->whereNotIn('status', ['diserahkan', 'selesai', 'dibatalkan'])
            ->whereDoesntHave('delivery', fn (Builder $query) => $query->where('delivery_status', 'selesai'))
            ->where(function (Builder $query): void {
                $query->where('status', 'siap')
                    ->orWhereHas('delivery', fn (Builder $delivery) => $delivery->where('delivery_status', 'siap'));
            });

        $reminders = Order::query()
            ->with(['customer:id,name', 'delivery:id,order_id,delivery_status'])
            ->whereNotIn('status', ['diserahkan', 'selesai', 'dibatalkan'])
            ->where(function (Builder $query) use ($today, $tomorrow): void {
                $query->where(function (Builder $overdue) use ($today): void {
                    $overdue->whereDate('delivery_date', '<', $today->toDateString())
                        ->whereDoesntHave('delivery', fn (Builder $delivery) => $delivery->where('delivery_status', 'selesai'));
                })->orWhereDate('delivery_date', $tomorrow->toDateString())
                    ->orWhere('status', 'siap')
                    ->orWhereHas('delivery', fn (Builder $delivery) => $delivery->where('delivery_status', 'siap'));
            })
            ->orderBy('delivery_date')
            ->orderBy('delivery_time')
            ->orderBy('id')
            ->limit(10)
            ->get()
            ->map(function (Order $order) use ($today): array {
                $isReady = $order->status === 'siap' || $order->delivery?->delivery_status === 'siap';
                $isOverdue = $order->delivery_date?->lt($today) && $order->delivery?->delivery_status !== 'selesai';

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer?->name ?? 'Pelanggan Umum',
                    'delivery_date' => $order->delivery_date?->format('Y-m-d'),
                    'delivery_time' => $order->delivery_time,
                    'kind' => $isOverdue ? 'overdue' : ($isReady ? 'ready' : 'tomorrow'),
                ];
            })
            ->values();

        $operationalSummary = [
            'todayOrders' => (clone $activeOrders)->whereDate('delivery_date', $today->toDateString())->count(),
            'tomorrowOrders' => (clone $activeOrders)->whereDate('delivery_date', $tomorrow->toDateString())->count(),
            'activePreOrders' => Order::query()
                ->where('type', 'po')
                ->whereNotIn('status', ['selesai', 'dibatalkan'])
                ->count(),
            'nextSevenDaysOrders' => (clone $activeOrders)
                ->whereBetween('delivery_date', [$tomorrow->toDateString(), $nextSevenDays->toDateString()])
                ->count(),
            'overdueOrders' => Order::query()
                ->whereDate('delivery_date', '<', $today->toDateString())
                ->whereNotIn('status', ['diserahkan', 'selesai', 'dibatalkan'])
                ->whereDoesntHave('delivery', fn (Builder $query) => $query->where('delivery_status', 'selesai'))
                ->count(),
            'readyOrders' => (clone $readyOrders)->count(),
            'todayRevenue' => Order::query()
                ->where('status', '!=', 'dibatalkan')
                ->whereHas('delivery', fn (Builder $query) => $query
                    ->where('delivery_status', 'selesai')
                    ->whereDate('delivered_at', $today->toDateString()))
                ->sum('total_amount'),
            'todayPaymentsReceived' => Payment::query()
                ->whereDate('payment_date', $today->toDateString())
                ->where('payment_type', '!=', 'refund')
                ->sum('amount'),
            'totalReceivable' => Order::query()
                ->where('amount_due', '>', 0)
                ->whereNotIn('status', ['dibatalkan'])
                ->sum('amount_due'),
            'reminders' => $reminders,
        ];

        return Inertia::render('Dashboard', [
            'catalogSummary' => $catalogSummary,
            'operationalSummary' => $operationalSummary,
            'todayDate' => $today->toDateString(),
        ]);
    }
}
