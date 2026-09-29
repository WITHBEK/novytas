<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return ['order_id' => Order::factory(), 'product_id' => null, 'product_name' => 'Тест бүтээгдэхүүний түүхэн нэр', 'sku' => 'TEST-1', 'unit_price' => 125000, 'quantity' => 1, 'subtotal' => 125000];
    }
}
