<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return ['order_number' => fake()->unique()->bothify('NV-########'), 'customer_name' => fake()->name(), 'phone' => fake()->numerify('99######'),
            'delivery_address' => 'Улаанбаатар, тест хаяг', 'subtotal' => 125000, 'delivery_fee' => 5000, 'total' => 130000,
            'order_status' => 'pending', 'payment_status' => 'pending'];
    }
}
