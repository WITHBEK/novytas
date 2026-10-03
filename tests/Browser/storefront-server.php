<?php

use App\Contracts\PaymentGateway;
use App\Models\Order;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Support\FakeQPayGateway;

define('LARAVEL_START', microtime(true));

if (getenv('APP_ENV') !== 'testing' || getenv('PAYMENT_DRIVER') !== 'fake') {
    throw new RuntimeException('The browser server requires the isolated test harness.');
}

/** Serve built assets during browser checks without touching an active developer hot file. */
$public = realpath(__DIR__.'/../../public');
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
if ($path !== '/' && is_file($public.$path)) {
    return false;
}

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->resolving(Vite::class, function (Vite $vite): void {
    $vite->useHotFile(__DIR__.'/nonexistent-browser.hot');
});
// The application only knows QPay. The harness swaps in the stand-in and adds a "bank paid" button
// target, then confirms through the real /check route exactly as a customer would after paying.
$app->booted(function () use ($app) {
    // After providers register, so the application's QPay binding is replaced for this harness only.
    $app->bind(PaymentGateway::class, FakeQPayGateway::class);
    Route::middleware('web')->post('/payment/{order:order_number}/test-paid', function (Order $order) {
        app(FakeQPayGateway::class)->simulateSuccess($order);

        return redirect('/payment/'.$order->order_number);
    });
});
$app->handleRequest(Request::capture());
