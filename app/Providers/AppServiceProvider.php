<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Contracts\SmsSender;
use App\Services\CartService;
use App\Services\Payments\FakeQPayGateway;
use App\Services\Payments\QPayGateway;
use App\Services\Sms\BrevoSmsSender;
use App\Services\Sms\LogSmsSender;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CartService::class);
        $this->app->bind(SmsSender::class, fn () => match (config('services.sms.driver')) {
            'brevo' => new BrevoSmsSender(config('services.sms.brevo.key'), (string) config('services.sms.brevo.sender', 'NOVYTAS')),
            default => new LogSmsSender,
        });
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
