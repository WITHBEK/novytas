<?php

use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;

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
$app->handleRequest(Request::capture());
