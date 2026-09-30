<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Demo catalog is for local development only; production gets the real Happy Noz range.
        if (app()->environment('local', 'testing')) {
            $this->call(CatalogDemoSeeder::class);
        }
        $this->call(HappyNozSeeder::class);
    }
}
