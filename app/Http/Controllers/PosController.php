<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class PosController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(): Response
    {
        Gate::authorize('create', Order::class);

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'description', 'is_active', 'sort_order']);

        $packages = ProductPackage::query()
            ->where('is_active', true)
            ->whereIn('quantity', ProductPackage::ALLOWED_QUANTITIES)
            ->orderBy('sort_order')
            ->orderBy('quantity')
            ->get(['id', 'name', 'quantity', 'allow_mix', 'mix_selling_price', 'is_active', 'sort_order']);

        $prices = ProductPrice::query()
            ->where('is_active', true)
            ->get(['id', 'product_id', 'package_id', 'selling_price', 'is_active']);

        $customers = Customer::query()
            ->with('addresses')
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        return Inertia::render('POS/Index', [
            'products' => $products,
            'packages' => $packages,
            'prices' => $prices,
            'customers' => $customers,
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        Gate::authorize('create', Order::class);

        $payload = $request->validated();
        $payload['type'] = 'pos';

        try {
            $order = $this->orderService->createOrder($request->user(), $payload);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        return redirect()->route('orders.show', $order->id)
            ->with('success', "Transaksi POS {$order->order_number} berhasil disimpan.");
    }
}
