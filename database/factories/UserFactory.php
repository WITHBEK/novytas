<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+976'.fake()->unique()->numerify('9#######'),
            'phone_verified_at' => now(),
            'is_active' => true,
        ];
    }

    public function google(): static
    {
        return $this->state(fn () => [
            'phone' => null, 'phone_verified_at' => null,
            'email' => fake()->unique()->safeEmail(), 'google_id' => (string) fake()->unique()->numerify('1##################'),
        ]);
    }
}
