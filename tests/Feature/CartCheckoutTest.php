<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Size;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_manage_cart(): void
    {
        $user = User::factory()->create();
        [$product, $stockItem] = $this->createProductWithStock(3);

        $this->actingAs($user)
            ->post(route('cart.add'), [
                'stock_item_id' => $stockItem->id,
                'quantity' => 2,
            ])
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'stock_item_id' => $stockItem->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)
            ->post(route('cart.update'), [
                'stock_item_id' => $stockItem->id,
                'quantity' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'stock_item_id' => $stockItem->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->post(route('cart.remove'), ['stock_item_id' => $stockItem->id])
            ->assertRedirect();

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'stock_item_id' => $stockItem->id,
        ]);
    }

    public function test_cart_quantity_cannot_exceed_stock(): void
    {
        $user = User::factory()->create();
        [$product, $stockItem] = $this->createProductWithStock(2);

        $this->actingAs($user)->post(route('cart.add'), [
            'stock_item_id' => $stockItem->id,
            'quantity' => 5,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'stock_item_id' => $stockItem->id,
            'quantity' => 2,
        ]);
    }

    public function test_checkout_creates_order_and_decrements_stock(): void
    {
        $user = User::factory()->create();
        [$product, $stockItem] = $this->createProductWithStock(3, 5000);

        CartItem::factory()->create([
            'user_id' => $user->id,
            'stock_item_id' => $stockItem->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($user)->post(route('checkout.store'), [
            'customer_last_name' => 'Иванов',
            'customer_first_name' => 'Иван',
            'customer_middle_name' => 'Иванович',
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(Order::STATUS_NEW, $order->status);
        $this->assertSame(10000.0, (float) $order->total);
        $this->assertCount(1, $order->items);
        $this->assertSame(1, $stockItem->fresh()->quantity);
        $this->assertDatabaseMissing('cart_items', ['user_id' => $user->id]);
    }

    public function test_checkout_fails_when_stock_is_insufficient(): void
    {
        $user = User::factory()->create();
        [$product, $stockItem] = $this->createProductWithStock(2);

        CartItem::factory()->create([
            'user_id' => $user->id,
            'stock_item_id' => $stockItem->id,
            'quantity' => 5,
        ]);

        $this->actingAs($user)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), [
                'customer_last_name' => 'Иванов',
                'customer_first_name' => 'Иван',
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, $stockItem->fresh()->quantity);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'stock_item_id' => $stockItem->id,
        ]);
    }

    /**
     * @return array{0: Product, 1: StockItem}
     */
    private function createProductWithStock(int $quantity, float $price = 5000): array
    {
        $product = Product::factory()->create(['price' => $price]);
        $size = Size::factory()->create(['value' => 42]);
        $stockItem = StockItem::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size->id,
            'quantity' => $quantity,
        ]);

        return [$product, $stockItem];
    }
}
