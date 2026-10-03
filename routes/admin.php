<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'create'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'store'])->name('login.store')->block(10, 10);
    Route::middleware('admin.auth')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::resource('products', Admin\ProductController::class)->except('show')->scoped(['product' => 'id']);
        Route::patch('products/{product:id}/status', [Admin\ProductController::class, 'status'])->name('products.status');
        Route::post('products/{product:id}/images', [Admin\ProductImageController::class, 'store'])->name('products.images.store');
        Route::put('products/{product:id}/images/{image}', [Admin\ProductImageController::class, 'update'])->name('products.images.update');
        Route::delete('products/{product:id}/images/{image}', [Admin\ProductImageController::class, 'destroy'])->name('products.images.destroy');
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::patch('categories/{category}/status', [Admin\CategoryController::class, 'status'])->whereNumber('category')->name('categories.status');
        Route::resource('brands', Admin\BrandController::class)->except('show');
        Route::patch('brands/{brand}/status', [Admin\BrandController::class, 'status'])->whereNumber('brand')->name('brands.status');
        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [Admin\OrderController::class, 'update'])->name('orders.status');
        Route::delete('orders/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');
        Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
        Route::put('customers/{customer}', [Admin\CustomerController::class, 'update'])->whereNumber('customer')->name('customers.update');
        Route::delete('customers/{customer}', [Admin\CustomerController::class, 'destroy'])->whereNumber('customer')->name('customers.destroy');
        Route::patch('customers/{customer}/status', [Admin\CustomerController::class, 'status'])->whereNumber('customer')->name('customers.status');
        Route::post('customers/{customer}/password', [Admin\CustomerController::class, 'resetPassword'])->whereNumber('customer')->name('customers.password');
        Route::get('couriers', [Admin\CourierController::class, 'index'])->name('couriers.index');
        Route::post('couriers', [Admin\CourierController::class, 'store'])->name('couriers.store');
        Route::patch('couriers/{courier}/status', [Admin\CourierController::class, 'update'])->whereNumber('courier')->name('couriers.status');
        Route::delete('couriers/{courier}', [Admin\CourierController::class, 'destroy'])->whereNumber('courier')->name('couriers.destroy');
        // Deliveries: admins watch and confirm; couriers work at /delivery.
        Route::get('deliveries', [Admin\DeliveryController::class, 'index'])->name('deliveries.index');
        Route::post('deliveries/{order}/confirm', [Admin\DeliveryController::class, 'confirm'])->whereNumber('order')->name('deliveries.confirm');
        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
    });
});
