<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function receivables(Request $request): Response
    {
        Gate::authorize('viewAny', Order::class);

        $openReceivables = Order::query()
            ->with(['customer:id,name,phone'])
            ->where('amount_due', '>', 0)
            ->whereNotIn('status', ['dibatalkan']);

        $totalReceivable = (clone $openReceivables)->sum('amount_due');
        $receivableCount = (clone $openReceivables)->count();
        $query = clone $openReceivables;

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($orders) use ($search): void {
                $orders->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customers) use ($search): void {
                        $customers->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->orderBy('delivery_date')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Payments/Receivables', [
            'orders' => $orders,
            'totalReceivable' => $totalReceivable,
            'receivableCount' => $receivableCount,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(StorePaymentRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('recordPayment', $order);

        $this->paymentService->recordPayment(
            $request->user(),
            $order,
            $request->validated()
        );

        $message = $request->validated('transaction_type') === 'refund'
            ? 'Refund berhasil dicatat.'
            : 'Pembayaran berhasil dicatat.';

        return redirect()->route('orders.show', $order)->with('success', $message);
    }

    public function receipt(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);
        $order->load(['customer:id,name,phone', 'user:id,name', 'items.mixItems', 'payments.user:id,name']);

        return Inertia::render('Orders/Receipt', ['order' => $order]);
    }
}
