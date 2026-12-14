<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DatatablesController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\SparepartController;
use App\Http\Controllers\StoreProfileController;
use App\Http\Controllers\Supplier\DeliveryPlanController;
use App\Http\Controllers\Supplier\PriorityController;
use App\Http\Controllers\Supplier\SupplierDashboardController;
use App\Http\Controllers\Supplier\ZoneController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
 */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

/*
|--------------------------------------------------------------------------
| AREA LOGIN
|--------------------------------------------------------------------------
 */
Route::middleware('auth')->group(function () {

    Route::get('/', [SupplierDashboardController::class, 'dashboard'])->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | CUSTOMER (TOKO PEMESAN)
    |--------------------------------------------------------------------------
     */
    Route::middleware('role:customer_admin,customer_staff')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');

        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::post('/orders/{order}/items', [OrderController::class, 'addItem'])->name('orders.items.add');
        Route::delete('/orders/items/{item}', [OrderController::class, 'removeItem'])->name('orders.items.remove');

        Route::post('/orders/{order}/preview', [OrderController::class, 'previewCheckout'])
            ->name('orders.previewCheckout');
        Route::post('/orders/{order}/final-checkout', [OrderController::class, 'finalCheckout'])
            ->name('orders.finalCheckout');
    });

    /*
    |--------------------------------------------------------------------------
    | SUPPLIER (TOKO PUSAT)
    |--------------------------------------------------------------------------
     */
    Route::middleware('role:supplier_admin,supplier_staff')->group(function () {

        // SPAREPART
        Route::get('/spareparts', [SparepartController::class, 'index'])->name('spareparts.index');
        Route::get('/spareparts/data', [SparepartController::class, 'getData'])->name('spareparts.data');
        Route::post('/spareparts', [SparepartController::class, 'store'])->name('spareparts.store');
        Route::get('/spareparts/{id}', [SparepartController::class, 'show'])->name('spareparts.show');
        Route::put('/spareparts/{id}', [SparepartController::class, 'update'])->name('spareparts.update');
        Route::delete('/spareparts/{id}', [SparepartController::class, 'destroy'])->name('spareparts.destroy');

        // ORDER MASUK (DataTables)
        Route::get('/orders-data', [DatatablesController::class, 'shipments'])->name('shipments.data');

        Route::prefix('supplier')->name('supplier.')->group(function () {
            Route::get('/dashboard', [SupplierDashboardController::class, 'dashboard'])
                ->name('dashboard');

            Route::get('/orders', [SupplierDashboardController::class, 'orders'])
                ->name('orders');
            Route::get('/orders/{order}', [SupplierDashboardController::class, 'show'])
                ->name('orders.show');

            // Prioritas fuzzy (satu order dan semua order)
            Route::post('/orders/process-all', [PriorityController::class, 'processAll'])
                ->name('orders.processAll');
            Route::post('/orders/{order}/process', [PriorityController::class, 'process'])
                ->name('shipments.process');

            // Pengiriman
            Route::post('/orders/{order}/ship', [ShipmentController::class, 'ship'])
                ->name('shipments.ship');
            Route::post('/orders/{order}/deliver', [ShipmentController::class, 'deliver'])
                ->name('shipments.deliver');

            // Rencana pengiriman
            Route::get('/delivery-plan', [DeliveryPlanController::class, 'index'])
                ->name('delivery-plan.index');
            Route::post('/delivery-plan', [DeliveryPlanController::class, 'generate'])
                ->name('delivery-plan.generate');
            Route::get('/delivery-plan/print', [DeliveryPlanController::class, 'print'])
                ->name('delivery-plan.print');

            // Zona toko
            Route::get('/zones', [ZoneController::class, 'index'])->name('zones.index');
            Route::post('/zones/{store}', [ZoneController::class, 'update'])->name('zones.update');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | PROFIL TOKO (customer dan supplier)
    |--------------------------------------------------------------------------
     */
    Route::get('/store/profile', [StoreProfileController::class, 'edit'])
        ->name('store.profile.edit');

    Route::post('/store/profile', [StoreProfileController::class, 'update'])
        ->name('store.profile.update');

    /*
    |--------------------------------------------------------------------------
    | LOKASI (proxy RajaOngkir/Komerce)
    |--------------------------------------------------------------------------
     */
    Route::get('/locations/provinces', [LocationController::class, 'provinces']);
    Route::get('/locations/cities/{province}', [LocationController::class, 'cities']);
    Route::get('/locations/districts/{city}', [LocationController::class, 'districts']);
    Route::get('/locations/subdistricts/{district}', [LocationController::class, 'subdistricts']);

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
