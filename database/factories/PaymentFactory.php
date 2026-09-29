<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return ['order_id' => Order::factory(), 'provider' => 'test-provider', 'invoice_id' => fake()->uuid(), 'payment_id' => null, 'amount' => 130000, 'status' => 'pending'];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => 'paid', 'payment_id' => fake()->uuid(), 'verified_at' => now(), 'paid_at' => now()]);
    }
}
