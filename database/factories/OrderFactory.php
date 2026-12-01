<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'customer_last_name' => fake()->lastName(),
            'customer_first_name' => fake()->firstName(),
            'customer_middle_name' => fake()->middleName() ?? '',
            'order_date' => now(),
            'status' => Order::STATUS_NEW,
            'total' => 0,
            'stock_applied' => false,
        ];
    }
}
