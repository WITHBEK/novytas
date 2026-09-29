<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(), 'brand_id' => Brand::factory(),
            'name_mn' => fake()->unique()->words(3, true), 'name_en' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(3), 'sku' => fake()->unique()->bothify('NV-#####'),
            'model' => fake()->bothify('M-###'), 'price' => 125000, 'stock_quantity' => 10,
            'is_active' => true, 'is_featured' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => ['stock_quantity' => 0]);
    }
}
