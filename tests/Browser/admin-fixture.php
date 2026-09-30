<?php

use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

/** Isolated browser fixtures. Never points at the application's local or production database. */
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$database = config('database.connections.sqlite.database');
if (! app()->environment('testing') || config('database.default') !== 'sqlite'
    || ! str_contains($database, 'novytas-admin-ui-') || ! is_file($database)
    || ! getenv('ADMIN_TEST_PASSWORD')) {
    throw new RuntimeException('Browser fixtures require an isolated temporary SQLite database.');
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
    Artisan::call('migrate', ['--path' => 'database/migrations/'.$migration, '--force' => true]);
}
Artisan::call('db:seed', ['--class' => CatalogDemoSeeder::class, '--force' => true]);
Admin::factory()->create(['username' => 'browser-test', 'name' => 'Browser Test Admin', 'password' => getenv('ADMIN_TEST_PASSWORD')]);
$order = Order::factory()->create(['order_number' => 'UI-ORDER-001', 'customer_name' => 'Тест захиалагч']);
OrderItem::factory()->create(['order_id' => $order->id]);
$ready = Order::factory()->create(['order_number' => 'UI-DELIVERY-001', 'delivery_address' => 'Сүхбаатар дүүрэг, 8-р хороо, Их тойруу 12, 3-р орц']);
$ready->forceFill(['payment_status' => 'paid', 'order_status' => 'confirmed'])->save();
OrderItem::factory()->create(['order_id' => $ready->id, 'product_name' => 'Автомат даралт хэмжигч', 'quantity' => 2]);
Payment::factory()->create(['order_id' => $order->id, 'provider_response' => ['secret' => 'MUST-NOT-RENDER']]);
$product = Product::where('slug', 'patient-monitor')->firstOrFail();
echo json_encode(['product' => $product->id, 'category' => $product->category_id, 'brand' => $product->brand_id, 'order' => $order->id]);
