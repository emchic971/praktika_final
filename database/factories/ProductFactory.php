<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'subcategory_id' => Subcategory::factory(),
            'manufacturer_id' => Manufacturer::factory(),
            'name' => 'Модель '.fake()->unique()->words(3, true),
            'image' => 'IMG_KS_195217.png',
            'description' => fake()->sentence(12),
            'composition' => 'Верх — натуральная кожа, подошва — резина',
            'price' => fake()->numberBetween(2000, 25000),
        ];
    }
}
