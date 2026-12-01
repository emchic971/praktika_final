<?php

namespace Database\Factories;

use App\Models\CartItem;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CartItem>
 */
class CartItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'stock_item_id' => StockItem::factory(),
            'quantity' => fake()->numberBetween(1, 3),
        ];
    }
}
