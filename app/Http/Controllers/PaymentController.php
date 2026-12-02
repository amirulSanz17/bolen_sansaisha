<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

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

    public function receipt(Order $order): Response
    {
        Gate::authorize('view', $order);
        $order->load(['customer:id,name,phone', 'user:id,name', 'items.mixItems', 'payments.user:id,name']);

        return Inertia::render('Orders/Receipt', ['order' => $order]);
    }
}
