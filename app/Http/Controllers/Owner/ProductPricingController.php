<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\CalculateMixRequest;
use App\Http\Requests\Owner\UpdateProductPriceRequest;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Services\ActivityLogService;
use App\Services\HppCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class ProductPricingController extends Controller
{
    public function __construct(
        private readonly HppCalculatorService $hppCalculator,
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
            ->where('quantity', '!=', 4)
            ->orderBy('sort_order')
            ->orderBy('quantity')
            ->get();

        $prices = ProductPrice::query()
            ->whereHas('package', fn ($q) => $q->where('quantity', '!=', 4))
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

        if ($package->quantity === 4) {
            abort(422, 'Paket isi 4 tidak diperbolehkan.');
        }

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $product, $package): void {
            $hppPerUnit = (float) $validated['hpp_per_unit'];
            $packagingCost = (float) $validated['packaging_cost'];
            $additionalCost = (float) $validated['additional_cost'];
            $targetMargin = round(((float) $validated['target_margin_percent']) / 100, 4);

            $hppTotal = $this->hppCalculator->calculatePackageHpp(
                $hppPerUnit,
                $package->quantity,
                $packagingCost,
                $additionalCost
            );

            $recommendedPrice = $this->hppCalculator->calculateRecommendedPrice($hppTotal, $targetMargin);
            $isManual = (bool) $validated['is_manual_price'];
            $sellingPrice = $isManual ? round((float) $validated['selling_price'], 2) : $recommendedPrice;

            $price = ProductPrice::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'package_id' => $package->id,
                ],
                [
                    'hpp_per_unit' => $hppPerUnit,
                    'packaging_cost' => $packagingCost,
                    'additional_cost' => $additionalCost,
                    'hpp_total' => $hppTotal,
                    'target_margin' => $targetMargin,
                    'recommended_price' => $recommendedPrice,
                    'selling_price' => $sellingPrice,
                    'is_manual_price' => $isManual,
                    'is_active' => (bool) $validated['is_active'],
                ]
            );

            $this->activityLog->log(
                'price.updated',
                "Mengatur harga {$product->name} ({$package->name}) menjadi Rp".number_format($sellingPrice, 0, ',', '.'),
                $price,
                [
                    'hpp_total' => $hppTotal,
                    'target_margin' => $targetMargin,
                    'recommended_price' => $recommendedPrice,
                    'selling_price' => $sellingPrice,
                    'is_manual_price' => $isManual,
                ]
            );
        });

        return back()->with('success', "Harga {$product->name} - {$package->name} berhasil disimpan.");
    }

    public function simulateMix(CalculateMixRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', ProductPrice::class);

        $validated = $request->validated();
        $package = ProductPackage::findOrFail($validated['package_id']);

        try {
            $result = $this->hppCalculator->calculateMixHpp(
                $package,
                $validated['composition'],
                isset($validated['packaging_cost']) ? (float) $validated['packaging_cost'] : null,
                isset($validated['additional_cost']) ? (float) $validated['additional_cost'] : null,
                isset($validated['target_margin_percent'])
                    ? round(((float) $validated['target_margin_percent']) / 100, 4)
                    : null
            );

            return response()->json([
                'ok' => true,
                'data' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
