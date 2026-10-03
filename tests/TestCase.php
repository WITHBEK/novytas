<?php

namespace Tests;

use App\Contracts\PaymentGateway;
use App\Services\Payments\QPayGateway;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\FakeQPayGateway;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->withoutVite();
        // The application only knows QPay; tests swap in the stand-in unless a test switches the driver to 'qpay'.
        $this->app->bind(PaymentGateway::class, fn () => config('payments.driver') === 'fake' ? new FakeQPayGateway : new QPayGateway);
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    }
}
