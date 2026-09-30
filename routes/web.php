<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\CustomerLoginController;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\RegisterController;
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

Route::match(['get', 'post'], '/payments/qpay/callback', QPayCallbackController::class)
    ->middleware('throttle:120,1,qpay-callback:')->name('payments.qpay.callback');

Route::get('/cart', [CartController::class, 'index'])->block(10, 10)->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->block(10, 10)->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->whereNumber('product')->block(10, 10)->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->whereNumber('product')->block(10, 10)->name('cart.destroy');
Route::delete('/cart', [CartController::class, 'clear'])->block(10, 10)->name('cart.clear');
// Browsing and the cart are open to everyone; placing an order requires a signed-in customer.
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->block(10, 10)->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1,checkout-payment:')->block(10, 10)->name('checkout.store');
});
Route::middleware('guest.order')->group(function () {
    Route::get('/payment/{order:order_number}', [PaymentController::class, 'show'])->block(10, 10)->name('payment.show');
    Route::get('/payment/{order:order_number}/status', [PaymentController::class, 'status'])->middleware('throttle:40,1,payment-status:')->name('payment.status');
    Route::post('/payment/{order:order_number}/check', [PaymentController::class, 'check'])->middleware('throttle:30,1,payment-check:')->block(10, 10)->name('payment.check');
    Route::post('/payment/{order:order_number}/retry', [PaymentController::class, 'retry'])->middleware('throttle:10,1,checkout-payment:')->block(10, 10)->name('payment.retry');
    Route::post('/payment/{order:order_number}/fake-success', [PaymentController::class, 'simulate'])->middleware('throttle:10,1,checkout-payment:')->block(10, 10)->name('payment.fake-success');
    Route::get('/orders/{order:order_number}/success', [OrderController::class, 'success'])->block(10, 10)->name('orders.success');
});

// Customer accounts: phone + 6-digit code or Google. Required to place an order.
Route::get('/login', [CustomerLoginController::class, 'show'])->name('login');
Route::post('/login', [CustomerLoginController::class, 'store'])->middleware('throttle:20,1,customer-login:')->name('login.store');
Route::get('/register', [RegisterController::class, 'show'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1,customer-register:')->name('register.store');
Route::get('/auth/google', [GoogleLoginController::class, 'redirect'])->middleware('throttle:20,1,login-google:')->name('auth.google');
Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])->middleware('throttle:20,1,login-google:')->name('auth.google.callback');
Route::middleware('auth')->group(function () {
    Route::post('/logout', [CustomerLoginController::class, 'logout'])->name('logout');
    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
});

require __DIR__.'/admin.php';
require __DIR__.'/delivery.php';
