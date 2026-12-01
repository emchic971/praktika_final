<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Size;
use App\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItem>
 */
class StockItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'size_id' => Size::factory(),
            'quantity' => fake()->numberBetween(0, 30),
        ];
    }
}
