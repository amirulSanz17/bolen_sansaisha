<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Expense::class);

        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['daily', 'weekly', 'monthly', 'yearly', 'custom'])],
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'required_if:period,custom', 'date'],
            'end_date' => ['nullable', 'required_if:period,custom', 'date', 'after_or_equal:start_date'],
        ]);

        $period = $validated['period'] ?? 'monthly';
        $timezone = config('app.timezone');
        $anchorDate = CarbonImmutable::parse($validated['date'] ?? now()->toDateString(), $timezone);

        [$startDate, $endDate] = match ($period) {
            'daily' => [$anchorDate, $anchorDate],
            'weekly' => [
                $anchorDate->startOfWeek(CarbonImmutable::MONDAY),
                $anchorDate->endOfWeek(CarbonImmutable::SUNDAY),
            ],
            'yearly' => [$anchorDate->startOfYear(), $anchorDate->endOfYear()],
            'custom' => [
                CarbonImmutable::parse($validated['start_date'], $timezone),
                CarbonImmutable::parse($validated['end_date'], $timezone),
            ],
            default => [$anchorDate->startOfMonth(), $anchorDate->endOfMonth()],
        };

        $startDay = $startDate->toDateString();
        $endDay = $endDate->toDateString();
        $startMoment = $startDate->startOfDay();
        $endMoment = $endDate->endOfDay();

        $completedOrders = Order::query()
            ->where('status', '!=', 'dibatalkan')
            ->whereHas('delivery', function ($deliveries) use ($startMoment, $endMoment): void {
                $deliveries->where('delivery_status', 'selesai')
                    ->whereBetween('delivered_at', [$startMoment, $endMoment]);
            });

        $revenue = (float) (clone $completedOrders)->sum('total_amount');
        $deliveredOrderCount = (clone $completedOrders)->count();
        $completedOrderIds = (clone $completedOrders)->select('orders.id');
        $costOfGoods = (float) OrderItem::query()
            ->whereIn('order_id', $completedOrderIds)
            ->sum(DB::raw('hpp_snapshot * quantity'));

        $periodPayments = Payment::query()->whereBetween('payment_date', [$startDay, $endDay]);
        $receivedPayments = (float) (clone $periodPayments)
            ->where('payment_type', '!=', 'refund')
            ->sum('amount');
        $refundedPayments = (float) (clone $periodPayments)
            ->where('payment_type', 'refund')
            ->sum('amount');

        $periodExpenses = Expense::query()->whereBetween('expense_date', [$startDay, $endDay]);
        $operatingExpenses = (float) (clone $periodExpenses)->sum('amount');
        $expenseCategories = (clone $periodExpenses)
            ->select('expense_category_id')
            ->selectRaw('SUM(amount) as total_amount')
            ->with('category:id,name')
            ->groupBy('expense_category_id')
            ->orderByDesc('total_amount')
            ->get()
            ->map(fn (Expense $expense): array => [
                'id' => $expense->expense_category_id,
                'name' => $expense->category->name,
                'total' => (float) $expense->total_amount,
            ])
            ->values();

        $currentReceivables = (float) Order::query()
            ->where('amount_due', '>', 0)
            ->where('status', '!=', 'dibatalkan')
            ->sum('amount_due');

        return Inertia::render('Owner/Reports/Index', [
            'filters' => [
                'period' => $period,
                'date' => $validated['date'] ?? now()->toDateString(),
                'start_date' => $period === 'custom' ? $startDay : '',
                'end_date' => $period === 'custom' ? $endDay : '',
            ],
            'periodStart' => $startDay,
            'periodEnd' => $endDay,
            'summary' => [
                'revenue' => round($revenue, 2),
                'receivedPayments' => round($receivedPayments, 2),
                'refundedPayments' => round($refundedPayments, 2),
                'netPayments' => round($receivedPayments - $refundedPayments, 2),
                'currentReceivables' => round($currentReceivables, 2),
                'costOfGoods' => round($costOfGoods, 2),
                'grossProfit' => round($revenue - $costOfGoods, 2),
                'operatingExpenses' => round($operatingExpenses, 2),
                'estimatedOperatingProfit' => round($revenue - $costOfGoods - $operatingExpenses, 2),
                'deliveredOrderCount' => $deliveredOrderCount,
            ],
            'expenseCategories' => $expenseCategories,
        ]);
    }
}
