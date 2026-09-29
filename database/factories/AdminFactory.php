<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AdminFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->name(), 'username' => fake()->unique()->userName(), 'password' => 'Testing-only!12345', 'is_active' => true, 'role' => 'admin'];
    }

    public function courier(): static
    {
        return $this->state(fn () => ['role' => 'courier'])->afterMaking(fn ($admin) => $admin->forceFill(['role' => 'courier']));
    }
}
