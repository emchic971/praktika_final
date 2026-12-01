<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Size;
use App\Models\StockItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_catalog_and_product_page(): void
    {
        [$first, $second] = $this->createTwoProducts();

        $this->get('/catalog')
            ->assertOk()
            ->assertSee($first->name)
            ->assertSee($second->name);

        $this->get(route('catalog.show', $first))
            ->assertOk()
            ->assertSee($first->name)
            ->assertSee($first->composition);
    }

    public function test_catalog_can_be_searched_and_filtered_by_category(): void
    {
        [$first, $second] = $this->createTwoProducts();
        $second->category()->associate($first->category)->save();

        $this->get('/catalog?q='.urlencode($first->name))
            ->assertOk()
            ->assertSee($first->name)
            ->assertDontSee($second->name);

        $this->get('/catalog?category='.urlencode($first->category->name))
            ->assertOk()
            ->assertSee($first->name)
            ->assertSee($second->name);

        $this->get('/catalog?category='.urlencode('Несуществующая категория'))
            ->assertOk()
            ->assertSee('Ничего не нашлось');
    }

    public function test_low_stock_products_are_highlighted(): void
    {
        $product = Product::factory()->create();
        $size = Size::factory()->create(['value' => 40]);
        StockItem::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size->id,
            'quantity' => 2,
        ]);

        $this->get('/catalog')
            ->assertOk()
            ->assertSee('product-card--low', false)
            ->assertSee('Осталось 2 пары');
    }

    /**
     * @return array{0: Product, 1: Product}
     */
    private function createTwoProducts(): array
    {
        $first = Product::factory()->create([
            'name' => 'Кроссовки для теста',
            'composition' => 'Верх — натуральная кожа',
        ]);
        $second = Product::factory()->create([
            'name' => 'Сапоги для теста',
            'composition' => 'Верх — замша',
        ]);

        $size = Size::factory()->create(['value' => 41]);

        foreach ([$first, $second] as $product) {
            StockItem::factory()->create([
                'product_id' => $product->id,
                'size_id' => $size->id,
                'quantity' => 10,
            ]);
        }

        return [$first, $second];
    }
}
