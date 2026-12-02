<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateDeliveryRequest;
use App\Http\Requests\Order\UpdateOrderItemMixRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Order::class);

        $query = Order::query()
            ->with(['customer:id,name,phone', 'user:id,name', 'delivery'])
            ->withCount('items');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($type = $request->input('type')) {
            if (in_array($type, ['pos', 'po'], true)) {
                $query->where('type', $type);
            }
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('delivery_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('delivery_date', '<=', $dateTo);
        }

        $orders = $query->orderByDesc('order_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $customers = Customer::query()->orderBy('name')->get(['id', 'name']);

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'customers' => $customers,
            'filters' => $request->only(['search', 'type', 'status', 'customer_id', 'date_from', 'date_to']),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Order::class);

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'description', 'is_active', 'sort_order']);

        $packages = ProductPackage::query()
            ->where('is_active', true)
            ->where('quantity', '!=', 4)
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

        return Inertia::render('Orders/Create', [
            'products' => $products,
            'packages' => $packages,
            'prices' => $prices,
            'customers' => $customers,
            'todayDate' => now()->toDateString(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        Gate::authorize('create', Order::class);

        $payload = $request->validated();
        $payload['type'] = 'po';

        try {
            $order = $this->orderService->createOrder($request->user(), $payload);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        return redirect()->route('orders.show', $order->id)
            ->with('success', "Pesanan Pre-Order {$order->order_number} berhasil dibuat.");
    }

    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);

        $order->load([
            'customer.addresses',
            'user:id,name,role',
            'items.mixItems',
            'delivery',
            'statusHistories.user:id,name',
            'payments.user:id,name',
        ]);

        $isOwner = $request->user()?->isOwner() ?? false;

        // Omit sensitive HPP snapshots for staff views on backend.
        if (! $isOwner) {
            $order->items->each(function (OrderItem $item): void {
                $item->makeHidden(['hpp_snapshot']);
                $item->mixItems->each(fn ($m) => $m->makeHidden(['hpp_per_unit_snapshot']));
            });
        }

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        return Inertia::render('Orders/Show', [
            'order' => $order,
            'products' => $products,
            'canViewHpp' => $isOwner,
            'todayDate' => now()->toDateString(),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('updateStatus', $order);

        $validated = $request->validated();

        try {
            $this->orderService->updateOrderStatus(
                $request->user(),
                $order,
                $validated['status'],
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Status pesanan {$order->order_number} berhasil diperbarui.");
    }

    public function updateDelivery(UpdateDeliveryRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('updateStatus', $order);

        $this->orderService->updateDelivery($request->user(), $order, $request->validated());

        return back()->with('success', 'Informasi penyerahan pesanan berhasil diperbarui.');
    }

    public function updateItemMix(UpdateOrderItemMixRequest $request, Order $order, OrderItem $item): RedirectResponse
    {
        Gate::authorize('updateMix', $order);

        $validated = $request->validated();

        try {
            $this->orderService->updateMixComposition(
                $request->user(),
                $order,
                $item,
                $validated['mix_composition'],
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['mix_composition' => $e->getMessage()]);
        }

        return back()->with('success', 'Komposisi paket campuran berhasil diperbarui dan dicatat di riwayat.');
    }
}
