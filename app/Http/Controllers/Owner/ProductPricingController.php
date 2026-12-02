<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateProductPriceRequest;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProductPricingController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', ProductPrice::class);

        $products = Product::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $packages = ProductPackage::query()
            ->whereIn('quantity', ProductPackage::ALLOWED_QUANTITIES)
            ->orderBy('sort_order')
            ->orderBy('quantity')
            ->get();

        $prices = ProductPrice::query()
            ->whereHas('package', fn ($query) => $query->whereIn('quantity', ProductPackage::ALLOWED_QUANTITIES))
            ->get();

        return Inertia::render('Owner/Pricing/Index', [
            'products' => $products,
            'packages' => $packages,
            'prices' => $prices,
        ]);
    }

    public function upsert(UpdateProductPriceRequest $request, Product $product, ProductPackage $package): RedirectResponse
    {
        Gate::authorize('update', ProductPrice::class);

        if (! in_array($package->quantity, ProductPackage::ALLOWED_QUANTITIES, true)) {
            abort(422, 'Ukuran paket tidak tersedia.');
        }

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $product, $package): void {
            $price = ProductPrice::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'package_id' => $package->id,
                ],
                [
                    'selling_price' => $validated['selling_price'],
                    'is_active' => (bool) $validated['is_active'],
                ]
            );

            $this->activityLog->log(
                'price.updated',
                "Mengatur harga {$product->name} ({$package->name}) menjadi Rp".number_format((float) $price->selling_price, 0, ',', '.'),
                $price,
                [
                    'selling_price' => $price->selling_price,
                    'is_active' => $price->is_active,
                ]
            );
        });

        return back()->with('success', "Harga {$product->name} - {$package->name} berhasil disimpan.");
    }
}
