<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreProductRequest;
use App\Http\Requests\Owner\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', Product::class);

        $products = Product::query()
            ->withCount(['prices as configured_prices_count' => function ($query) {
                $query->where('selling_price', '>', 0);
            }])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $packages = ProductPackage::query()
            ->whereIn('quantity', ProductPackage::ALLOWED_QUANTITIES)
            ->orderBy('sort_order')
            ->orderBy('quantity')
            ->get();

        return Inertia::render('Owner/Products/Index', [
            'products' => $products,
            'packages' => $packages,
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $product = Product::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
                'sort_order' => $validated['sort_order'] ?? (Product::max('sort_order') + 1),
            ]);

            $packages = ProductPackage::query()
                ->whereIn('quantity', ProductPackage::ALLOWED_QUANTITIES)
                ->get();
            foreach ($packages as $package) {
                ProductPrice::create([
                    'product_id' => $product->id,
                    'package_id' => $package->id,
                    'selling_price' => 0,
                    'is_active' => true,
                ]);
            }

            $this->activityLog->log(
                'product.created',
                "Menambahkan varian produk: {$product->name}",
                $product
            );
        });

        return redirect()->route('owner.products.index')
            ->with('success', 'Varian produk berhasil ditambahkan.');
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $product): void {
            $product->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
                'sort_order' => $validated['sort_order'] ?? $product->sort_order,
            ]);

            $this->activityLog->log(
                'product.updated',
                "Memperbarui varian produk: {$product->name}",
                $product
            );
        });

        return redirect()->route('owner.products.index')
            ->with('success', "Varian {$product->name} berhasil diperbarui.");
    }
}
