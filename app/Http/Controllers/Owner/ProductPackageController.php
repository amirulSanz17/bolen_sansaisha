<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StorePackageRequest;
use App\Http\Requests\Owner\UpdatePackageRequest;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Services\ActivityLogService;
use App\Services\HppCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProductPackageController extends Controller
{
    public function __construct(
        private readonly HppCalculatorService $hppCalculator,
        private readonly ActivityLogService $activityLog
    ) {}

    public function store(StorePackageRequest $request): RedirectResponse
    {
        Gate::authorize('create', ProductPackage::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $marginDecimal = round(((float) $validated['mix_target_margin_percent']) / 100, 4);

            $package = ProductPackage::create([
                'name' => $validated['name'],
                'quantity' => $validated['quantity'],
                'allow_mix' => $validated['quantity'] > 1 ? $validated['allow_mix'] : false,
                'default_packaging_cost' => $validated['default_packaging_cost'],
                'default_additional_cost' => $validated['default_additional_cost'],
                'mix_target_margin' => $marginDecimal,
                'mix_selling_price' => $validated['mix_selling_price'] ?? null,
                'is_mix_manual_price' => $validated['is_mix_manual_price'],
                'is_active' => $validated['is_active'],
                'sort_order' => $validated['sort_order'] ?? (ProductPackage::max('sort_order') + 1),
            ]);

            $products = Product::all();
            foreach ($products as $product) {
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
                'package.created',
                "Menambahkan ukuran paket: {$package->name} (isi {$package->quantity})",
                $package
            );
        });

        return back()->with('success', 'Ukuran paket baru berhasil ditambahkan.');
    }

    public function update(UpdatePackageRequest $request, ProductPackage $package): RedirectResponse
    {
        Gate::authorize('update', $package);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $package): void {
            $marginDecimal = round(((float) $validated['mix_target_margin_percent']) / 100, 4);

            $package->update([
                'name' => $validated['name'],
                'quantity' => $validated['quantity'],
                'allow_mix' => $validated['quantity'] > 1 ? $validated['allow_mix'] : false,
                'default_packaging_cost' => $validated['default_packaging_cost'],
                'default_additional_cost' => $validated['default_additional_cost'],
                'mix_target_margin' => $marginDecimal,
                'mix_selling_price' => $validated['mix_selling_price'] ?? null,
                'is_mix_manual_price' => $validated['is_mix_manual_price'],
                'is_active' => $validated['is_active'],
                'sort_order' => $validated['sort_order'] ?? $package->sort_order,
            ]);

            $this->activityLog->log(
                'package.updated',
                "Memperbarui konfigurasi paket: {$package->name}",
                $package,
                [
                    'default_packaging_cost' => $package->default_packaging_cost,
                    'default_additional_cost' => $package->default_additional_cost,
                    'mix_selling_price' => $package->mix_selling_price,
                ]
            );
        });

        return back()->with('success', "Paket {$package->name} berhasil diperbarui.");
    }
}
