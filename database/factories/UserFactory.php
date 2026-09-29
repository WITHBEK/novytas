<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+976'.fake()->unique()->numerify('9#######'),
            'password' => static::$password ??= Hash::make('482915'),
            'is_active' => true,
        ];
    }

    public function google(): static
    {
        return $this->state(fn () => [
            'phone' => null, 'password' => null,
            'email' => fake()->unique()->safeEmail(), 'google_id' => (string) fake()->unique()->numerify('1##################'),
        ]);
    }
}
