<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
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

        $startMoment = $startDate->startOfDay();
        $endMoment = $endDate->endOfDay();

        $completedOrders = Order::query()
            ->where('status', '!=', 'dibatalkan')
            ->whereHas('delivery', function ($deliveries) use ($startMoment, $endMoment): void {
                $deliveries->where('delivery_status', 'selesai')
                    ->whereBetween('delivered_at', [$startMoment, $endMoment]);
            });

        $revenue = (clone $completedOrders)->sum('total_amount');
        $deliveredOrderCount = (clone $completedOrders)->count();

        $periodPayments = Payment::query()->whereBetween('payment_date', [$startDate->toDateString(), $endDate->toDateString()]);
        $receivedPayments = (clone $periodPayments)
            ->where('payment_type', '!=', 'refund')
            ->sum('amount');
        $refundedPayments = (clone $periodPayments)
            ->where('payment_type', 'refund')
            ->sum('amount');
        $netPayments = (clone $periodPayments)
            ->selectRaw("SUM(CASE WHEN payment_type = 'refund' THEN -amount ELSE amount END) as net_payments")
            ->value('net_payments') ?? '0.00';

        return Inertia::render('Owner/Reports/Index', [
            'filters' => [
                'period' => $period,
                'date' => $validated['date'] ?? now()->toDateString(),
                'start_date' => $period === 'custom' ? $startDate->toDateString() : '',
                'end_date' => $period === 'custom' ? $endDate->toDateString() : '',
            ],
            'periodStart' => $startDate->toDateString(),
            'periodEnd' => $endDate->toDateString(),
            'summary' => [
                'revenue' => $revenue,
                'receivedPayments' => $receivedPayments,
                'refundedPayments' => $refundedPayments,
                'netPayments' => $netPayments,
                'deliveredOrderCount' => $deliveredOrderCount,
            ],
        ]);
    }
}
