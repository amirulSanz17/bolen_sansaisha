<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StorePackageRequest;
use App\Http\Requests\Owner\UpdatePackageRequest;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProductPackageController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function store(StorePackageRequest $request): RedirectResponse
    {
        Gate::authorize('create', ProductPackage::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $package = ProductPackage::create([
                'name' => $validated['name'],
                'quantity' => $validated['quantity'],
                'allow_mix' => $validated['quantity'] > 1 ? $validated['allow_mix'] : false,
                'mix_selling_price' => $validated['quantity'] > 1 && $validated['allow_mix']
                    ? ($validated['mix_selling_price'] ?? null)
                    : null,
                'is_active' => $validated['is_active'],
                'sort_order' => $validated['sort_order'] ?? (ProductPackage::max('sort_order') + 1),
            ]);

            $products = Product::all();
            foreach ($products as $product) {
                ProductPrice::create([
                    'product_id' => $product->id,
                    'package_id' => $package->id,
                    'selling_price' => 0,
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
            $package->update([
                'name' => $validated['name'],
                'quantity' => $validated['quantity'],
                'allow_mix' => $validated['quantity'] > 1 ? $validated['allow_mix'] : false,
                'mix_selling_price' => $validated['quantity'] > 1 && $validated['allow_mix']
                    ? ($validated['mix_selling_price'] ?? null)
                    : null,
                'is_active' => $validated['is_active'],
                'sort_order' => $validated['sort_order'] ?? $package->sort_order,
            ]);

            $this->activityLog->log(
                'package.updated',
                "Memperbarui konfigurasi paket: {$package->name}",
                $package,
                ['mix_selling_price' => $package->mix_selling_price]
            );
        });

        return back()->with('success', "Paket {$package->name} berhasil diperbarui.");
    }
}
