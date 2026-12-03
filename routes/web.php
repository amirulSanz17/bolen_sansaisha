<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderExportController;
use App\Http\Controllers\Owner\ProductController;
use App\Http\Controllers\Owner\ProductPackageController;
use App\Http\Controllers\Owner\ProductPricingController;
use App\Http\Controllers\Owner\ReportController;
use App\Http\Controllers\Owner\UserController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PosController;
use Illuminate\Support\Facades\Route;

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

// Authenticated Routes (Owner & Staff)
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Unified Dashboard Entry
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // POS (Penjualan Langsung)
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');

    // Pre-Order & Unified Order Management
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/export/{format}', [OrderExportController::class, 'download'])
        ->whereIn('format', ['xlsx', 'pdf', 'csv'])
        ->name('orders.export');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/orders/{order}/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/orders/{order}/receipt', [PaymentController::class, 'receipt'])->name('orders.receipt');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::patch('/orders/{order}/delivery', [OrderController::class, 'updateDelivery'])->name('orders.update-delivery');
    Route::put('/orders/{order}/items/{item}/mix', [OrderController::class, 'updateItemMix'])->name('orders.update-item-mix');

    // Customer Directory & Quick Create
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');

    // Owner Dedicated Routes
    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        // Sales reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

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

        // Manual product pricing
        Route::get('/pricing', [ProductPricingController::class, 'index'])->name('pricing.index');
        Route::put('/pricing/{product}/{package}', [ProductPricingController::class, 'upsert'])->name('pricing.upsert');
    });
});
