<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'create'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'store'])->name('login.store')->block(10, 10);
    Route::middleware('admin.auth')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'destroy'])->name('logout');

        // Back office: admins only.
        Route::middleware('staff.role:admin')->group(function () {
            Route::get('/', Admin\DashboardController::class)->name('dashboard');
            Route::resource('products', Admin\ProductController::class)->except('show')->scoped(['product' => 'id']);
            Route::post('products/{product:id}/images', [Admin\ProductImageController::class, 'store'])->name('products.images.store');
            Route::put('products/{product:id}/images/{image}', [Admin\ProductImageController::class, 'update'])->name('products.images.update');
            Route::delete('products/{product:id}/images/{image}', [Admin\ProductImageController::class, 'destroy'])->name('products.images.destroy');
            Route::resource('categories', Admin\CategoryController::class)->except('show');
            Route::resource('brands', Admin\BrandController::class)->except('show');
            Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
            Route::patch('orders/{order}/status', [Admin\OrderController::class, 'update'])->name('orders.status');
            Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
            Route::patch('customers/{customer}/status', [Admin\CustomerController::class, 'update'])->whereNumber('customer')->name('customers.status');
            Route::post('customers/{customer}/password', [Admin\CustomerController::class, 'resetPassword'])->whereNumber('customer')->name('customers.password');
            Route::get('couriers', [Admin\CourierController::class, 'index'])->name('couriers.index');
            Route::post('couriers', [Admin\CourierController::class, 'store'])->name('couriers.store');
            Route::patch('couriers/{courier}/status', [Admin\CourierController::class, 'update'])->whereNumber('courier')->name('couriers.status');
            Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        });

        // Delivery board: couriers (admins may look too).
        Route::middleware('staff.role:courier,admin')->prefix('deliveries')->name('deliveries.')->group(function () {
            Route::get('/', [Admin\DeliveryController::class, 'index'])->name('index');
            Route::post('{order}/claim', [Admin\DeliveryController::class, 'claim'])->whereNumber('order')->name('claim');
            Route::post('{order}/ship', [Admin\DeliveryController::class, 'ship'])->whereNumber('order')->name('ship');
            Route::post('{order}/deliver', [Admin\DeliveryController::class, 'deliver'])->whereNumber('order')->name('deliver');
            Route::post('{order}/release', [Admin\DeliveryController::class, 'release'])->whereNumber('order')->name('release');
        });
    });
});
