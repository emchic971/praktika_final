<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 3);
        $unitPrice = fake()->numberBetween(2000, 25000);

        return [
            'order_id' => Order::factory(),
            'stock_item_id' => null,
            'product_name' => 'Модель '.fake()->words(3, true),
            'size_value' => fake()->randomElement([36, 37, 38, 39, 40, 41, 42]),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => $unitPrice * $quantity,
        ];
    }
}
