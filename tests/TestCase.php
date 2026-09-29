<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        // Isolate this UI suite from unrelated, pre-existing auth migrations.
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_09_26_170837_create_catalog_tables.php',
            '--force' => true,
        ])->assertSuccessful();
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_09_27_115510_extend_product_domain.php',
            '--force' => true,
        ])->assertSuccessful();
        $this->withoutVite();
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_09_27_122044_create_admin_and_order_tables.php',
            '--force' => true,
        ])->assertSuccessful();
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_09_27_232034_extend_orders_for_guest_checkout.php',
            '--force' => true,
        ])->assertSuccessful();
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_09_29_090000_add_stock_reservation_to_orders.php',
            '--force' => true,
        ])->assertSuccessful();
    }
}
