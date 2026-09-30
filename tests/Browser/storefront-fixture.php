<?php

use App\Models\Order;
use App\Models\Product;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

/** Browser-only fixtures and readback, restricted to this harness's temporary database. */
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$database = config('database.connections.sqlite.database');
$temporary = realpath(sys_get_temp_dir());
$databaseDirectory = is_string($database) ? realpath(dirname($database)) : false;

if (! app()->environment('testing') || config('database.default') !== 'sqlite'
    || config('payments.driver') !== 'fake' || ! $databaseDirectory || ! $temporary
    || dirname($databaseDirectory) !== $temporary
    || ! str_starts_with(basename($databaseDirectory), 'novytas-storefront-ui-')
    || basename($database) !== 'browser.sqlite' || ! is_file($database)) {
    throw new RuntimeException('Browser fixtures require an isolated temporary SQLite database and fake payments.');
}

if (($argv[1] ?? 'seed') === 'state') {
    $order = Order::query()->latest('id')->firstOrFail();
    $payment = $order->payments()->latest('id')->firstOrFail();
    echo json_encode([
        'order_number' => $order->order_number,
        'order_status' => $order->order_status->value,
        'payment_status' => $order->payment_status,
        'payment_provider' => $payment->provider,
        'payment_count' => $order->payments()->count(),
        'payment_amount' => $payment->amount,
        'order_total' => $order->total_amount,
        'stock' => Product::where('slug', 'patient-monitor')->value('stock_quantity'),
    ], JSON_THROW_ON_ERROR);
    exit;
}

foreach ([
    '0001_01_01_000000_create_users_table.php',
    '2026_09_26_154903_make_users_phone_only.php',
    '2026_09_26_155005_create_otp_codes_table.php',
    '2026_09_26_170837_create_catalog_tables.php',
    '2026_09_27_115510_extend_product_domain.php',
    '2026_09_27_122044_create_admin_and_order_tables.php',
    '2026_09_27_232034_extend_orders_for_guest_checkout.php',
    '2026_09_29_090000_add_stock_reservation_to_orders.php',
    '2026_09_29_120000_add_customer_accounts.php',
    '2026_09_29_180000_replace_phone_codes_with_passwords.php',
    '2026_09_29_200000_add_couriers.php',
    '2026_09_29_220000_add_delivery_confirmation.php',
] as $migration) {
    Artisan::call('migrate', ['--path' => 'database/migrations/'.$migration, '--force' => true, '--no-interaction' => true]);
}
Artisan::call('db:seed', ['--class' => CatalogDemoSeeder::class, '--force' => true, '--no-interaction' => true]);

echo json_encode(['products' => Product::count()], JSON_THROW_ON_ERROR);
