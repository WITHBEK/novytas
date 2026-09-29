<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Services\CartService;
use App\Services\Payments\FakeQPayGateway;
use App\Services\Payments\QPayGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CartService::class);
        $this->app->bind(PaymentGateway::class, fn () => config('payments.driver') === 'fake'
            ? new FakeQPayGateway
            : new QPayGateway);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
