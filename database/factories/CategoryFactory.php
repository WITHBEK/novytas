<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return ['name_mn' => fake()->unique()->words(2, true), 'slug' => fake()->unique()->slug(2), 'is_active' => true];
    }
}
