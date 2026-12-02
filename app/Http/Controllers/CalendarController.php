<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Order::class);

        $filters = $request->validate([
            'view' => ['nullable', 'in:day,week,month'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $view = $filters['view'] ?? 'month';
        $selectedDate = CarbonImmutable::parse($filters['date'] ?? today()->toDateString());
        $today = CarbonImmutable::today();

        [$rangeStart, $rangeEnd] = match ($view) {
            'day' => [$selectedDate, $selectedDate],
            'week' => [
                $selectedDate->startOfWeek(Carbon::MONDAY),
                $selectedDate->startOfWeek(Carbon::MONDAY)->addDays(6),
            ],
            default => [
                $selectedDate->startOfMonth()->startOfWeek(Carbon::MONDAY),
                $selectedDate->endOfMonth()->endOfWeek(Carbon::SUNDAY),
            ],
        };

        $ordersByDate = Order::query()
            ->with([
                'customer:id,name,phone',
                'delivery:id,order_id,delivery_method,delivery_status',
            ])
            ->whereNotIn('status', ['dibatalkan'])
            ->whereBetween('delivery_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->orderBy('delivery_time')
            ->orderBy('id')
            ->get([
                'id',
                'order_number',
                'type',
                'customer_id',
                'delivery_date',
                'delivery_time',
                'status',
                'payment_status',
            ])
            ->groupBy(fn (Order $order): string => $order->delivery_date->format('Y-m-d'));

        $days = [];
        for ($date = $rangeStart; $date->lessThanOrEqualTo($rangeEnd); $date = $date->addDay()) {
            $dateValue = $date->toDateString();
            $days[] = [
                'date' => $dateValue,
                'day' => $date->day,
                'isToday' => $dateValue === $today->toDateString(),
                'isCurrentMonth' => $date->year === $selectedDate->year
                    && $date->month === $selectedDate->month,
                'orders' => $ordersByDate->get($dateValue, collect())
                    ->map(fn (Order $order): array => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'type' => $order->type,
                        'customer_name' => $order->customer?->name ?? 'Pelanggan Umum',
                        'delivery_time' => $order->delivery_time,
                        'status' => $order->status,
                        'payment_status' => $order->payment_status,
                        'delivery_status' => $order->delivery?->delivery_status,
                    ])
                    ->values(),
            ];
        }

        $periodStep = match ($view) {
            'day' => 1,
            'week' => 7,
            default => null,
        };
        $previousDate = $periodStep === null
            ? $selectedDate->startOfMonth()->subMonth()->toDateString()
            : $selectedDate->subDays($periodStep)->toDateString();
        $nextDate = $periodStep === null
            ? $selectedDate->startOfMonth()->addMonth()->toDateString()
            : $selectedDate->addDays($periodStep)->toDateString();

        return Inertia::render('Calendar/Index', [
            'view' => $view,
            'selectedDate' => $selectedDate->toDateString(),
            'todayDate' => $today->toDateString(),
            'periodStart' => $rangeStart->toDateString(),
            'periodEnd' => $rangeEnd->toDateString(),
            'previousDate' => $previousDate,
            'nextDate' => $nextDate,
            'days' => $days,
        ]);
    }
}
