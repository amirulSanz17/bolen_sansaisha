<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreProductRequest;
use App\Http\Requests\Owner\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Services\ActivityLogService;
use App\Services\HppCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(
        private readonly HppCalculatorService $hppCalculator,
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
            ->where('quantity', '!=', 4)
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
                'base_hpp' => $validated['base_hpp'],
                'is_active' => $validated['is_active'],
                'sort_order' => $validated['sort_order'] ?? (Product::max('sort_order') + 1),
            ]);

            $packages = ProductPackage::query()->where('quantity', '!=', 4)->get();
            foreach ($packages as $package) {
                $hppTotal = $this->hppCalculator->calculatePackageHpp(
                    (float) $product->base_hpp,
                    $package->quantity,
                    (float) $package->default_packaging_cost,
                    (float) $package->default_additional_cost
                );
                $targetMargin = 0.3000;
                $recommended = $this->hppCalculator->calculateRecommendedPrice($hppTotal, $targetMargin);

                ProductPrice::create([
                    'product_id' => $product->id,
                    'package_id' => $package->id,
                    'hpp_per_unit' => $product->base_hpp,
                    'packaging_cost' => $package->default_packaging_cost,
                    'additional_cost' => $package->default_additional_cost,
                    'hpp_total' => $hppTotal,
                    'target_margin' => $targetMargin,
                    'recommended_price' => $recommended,
                    'selling_price' => (float) $product->base_hpp > 0 ? $recommended : 0,
                    'is_manual_price' => false,
                    'is_active' => true,
                ]);
            }

            $this->activityLog->log(
                'product.created',
                "Menambahkan varian produk: {$product->name}",
                $product,
                ['base_hpp' => $product->base_hpp]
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
            $oldHpp = (float) $product->base_hpp;

            $product->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'base_hpp' => $validated['base_hpp'],
                'is_active' => $validated['is_active'],
                'sort_order' => $validated['sort_order'] ?? $product->sort_order,
            ]);

            if (! empty($validated['sync_prices'])) {
                $prices = $product->prices()->with('package')->get();
                foreach ($prices as $price) {
                    if (! $price->package || $price->package->quantity === 4) {
                        continue;
                    }

                    $hppTotal = $this->hppCalculator->calculatePackageHpp(
                        (float) $product->base_hpp,
                        $price->package->quantity,
                        (float) $price->packaging_cost,
                        (float) $price->additional_cost
                    );
                    $recommended = $this->hppCalculator->calculateRecommendedPrice(
                        $hppTotal,
                        (float) $price->target_margin
                    );

                    $price->update([
                        'hpp_per_unit' => $product->base_hpp,
                        'hpp_total' => $hppTotal,
                        'recommended_price' => $recommended,
                        'selling_price' => $price->is_manual_price ? $price->selling_price : $recommended,
                    ]);
                }
            }

            $this->activityLog->log(
                'product.updated',
                "Memperbarui varian produk: {$product->name}",
                $product,
                [
                    'old_base_hpp' => $oldHpp,
                    'new_base_hpp' => (float) $product->base_hpp,
                    'sync_prices' => ! empty($validated['sync_prices']),
                ]
            );
        });

        return redirect()->route('owner.products.index')
            ->with('success', "Varian {$product->name} berhasil diperbarui.");
    }
}
