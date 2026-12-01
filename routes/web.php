<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Owner\ProductController;
use App\Http\Controllers\Owner\ProductPackageController;
use App\Http\Controllers\Owner\ProductPricingController;
use App\Http\Controllers\Owner\UserController;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Manajemen Bolen Sansaisha
|--------------------------------------------------------------------------
*/

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return redirect()->route('login');
    });

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

// Authenticated Routes
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Unified Dashboard Entry
    Route::get('/dashboard', function () {
        $user = request()->user();
        $summary = null;

        if ($user && $user->isOwner()) {
            $totalProducts = Product::where('is_active', true)->count();
            $totalPackages = ProductPackage::where('is_active', true)->where('quantity', '!=', 4)->count();
            $configuredPrices = ProductPrice::where('selling_price', '>', 0)->count();
            $totalPriceSlots = ProductPrice::count();

            $summary = [
                'activeProducts' => $totalProducts,
                'activePackages' => $totalPackages,
                'configuredPrices' => $configuredPrices,
                'totalPriceSlots' => $totalPriceSlots,
            ];
        }

        return Inertia::render('Dashboard', [
            'catalogSummary' => $summary,
        ]);
    })->name('dashboard');

    // Owner Dedicated Routes
    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        // User & Staff Management
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Products & Packages Management
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');

        Route::post('/packages', [ProductPackageController::class, 'store'])->name('packages.store');
        Route::put('/packages/{package}', [ProductPackageController::class, 'update'])->name('packages.update');

        // Pricing, HPP, Margin & Mix Simulator
        Route::get('/pricing', [ProductPricingController::class, 'index'])->name('pricing.index');
        Route::put('/pricing/{product}/{package}', [ProductPricingController::class, 'upsert'])->name('pricing.upsert');
        Route::post('/pricing/simulate-mix', [ProductPricingController::class, 'simulateMix'])->name('pricing.simulate-mix');
    });
});
