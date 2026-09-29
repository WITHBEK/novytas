<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\QPayCallbackController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/news', [PageController::class, 'news'])->name('news');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');

Route::post('/payments/qpay/callback', QPayCallbackController::class)
    ->middleware('throttle:120,1,qpay-callback:')->name('payments.qpay.callback');

Route::get('/cart', [CartController::class, 'index'])->block(10, 10)->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->block(10, 10)->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->whereNumber('product')->block(10, 10)->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->whereNumber('product')->block(10, 10)->name('cart.destroy');
Route::delete('/cart', [CartController::class, 'clear'])->block(10, 10)->name('cart.clear');
Route::get('/checkout', [CheckoutController::class, 'index'])->block(10, 10)->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1,checkout-payment:')->block(10, 10)->name('checkout.store');
Route::middleware('guest.order')->group(function () {
    Route::get('/payment/{order:order_number}', [PaymentController::class, 'show'])->block(10, 10)->name('payment.show');
    Route::post('/payment/{order:order_number}/check', [PaymentController::class, 'check'])->middleware('throttle:30,1,payment-check:')->block(10, 10)->name('payment.check');
    Route::post('/payment/{order:order_number}/retry', [PaymentController::class, 'retry'])->middleware('throttle:10,1,checkout-payment:')->block(10, 10)->name('payment.retry');
    Route::post('/payment/{order:order_number}/fake-success', [PaymentController::class, 'simulate'])->middleware('throttle:10,1,checkout-payment:')->block(10, 10)->name('payment.fake-success');
    Route::get('/orders/{order:order_number}/success', [OrderController::class, 'success'])->block(10, 10)->name('orders.success');
});

require __DIR__.'/admin.php';
