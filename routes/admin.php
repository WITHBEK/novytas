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
        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
    });
});
