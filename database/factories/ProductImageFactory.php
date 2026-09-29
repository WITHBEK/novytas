<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductImageFactory extends Factory
{
    public function definition(): array
    {
        return ['product_id' => Product::factory(), 'path' => 'images/monitor.svg', 'alt' => 'Хяналтын монитор', 'is_primary' => false, 'sort_order' => 0];
    }
}
