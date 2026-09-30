<?php

use App\Http\Controllers\Delivery;
use Illuminate\Support\Facades\Route;

// Courier site: its own sign-in and session (see AdminSession), separate from the admin.
Route::prefix('delivery')->name('delivery.')->group(function () {
    Route::get('login', [Delivery\AuthController::class, 'create'])->name('login');
    Route::post('login', [Delivery\AuthController::class, 'store'])->name('login.store');
    Route::middleware('courier.auth')->group(function () {
        Route::post('logout', [Delivery\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', [Delivery\BoardController::class, 'index'])->name('index');
        Route::post('{order}/claim', [Delivery\BoardController::class, 'claim'])->whereNumber('order')->name('claim');
        Route::post('{order}/ship', [Delivery\BoardController::class, 'ship'])->whereNumber('order')->name('ship');
        Route::post('{order}/deliver', [Delivery\BoardController::class, 'deliver'])->whereNumber('order')->name('deliver');
        Route::post('{order}/release', [Delivery\BoardController::class, 'release'])->whereNumber('order')->name('release');
    });
});
