<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Size;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_order_and_stock_is_decremented(): void
    {
        $manager = User::factory()->manager()->create();
        [$product, $stockItem] = $this->createProductWithStock(10, 4500);

        $response = $this->actingAs($manager)->post(route('staff.orders.store'), $this->orderPayload($stockItem, 2));

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(9000.0, (float) $order->total);
        $this->assertSame(8, $stockItem->fresh()->quantity);
        $this->assertTrue($order->stock_applied);
        $this->assertSame($product->name, $order->items->first()->product_name);
    }

    public function test_manager_cannot_edit_existing_order(): void
    {
        $manager = User::factory()->manager()->create();
        [, $stockItem] = $this->createProductWithStock(10);
        $order = $this->createOrderFor($stockItem, 1);

        $this->actingAs($manager)
            ->get(route('staff.orders.edit', $order))
            ->assertForbidden();
    }

    public function test_admin_can_edit_order_and_stock_is_recalculated(): void
    {
        $admin = User::factory()->admin()->create();
        [, $stockItem] = $this->createProductWithStock(10, 4500);
        $order = $this->createOrderFor($stockItem, 2);

        $this->assertSame(8, $stockItem->fresh()->quantity);

        $payload = $this->orderPayload($stockItem, 3);
        $payload['status'] = Order::STATUS_CONFIRMED;

        $this->actingAs($admin)
            ->put(route('staff.orders.update', $order), $payload)
            ->assertRedirect(route('orders.show', $order));

        $order->refresh();

        $this->assertSame(3, $order->items()->first()->quantity);
        $this->assertSame(13500.0, (float) $order->total);
        $this->assertSame(7, $stockItem->fresh()->quantity);
        $this->assertSame(Order::STATUS_CONFIRMED, $order->status);
    }

    public function test_deleting_order_returns_items_to_stock(): void
    {
        $manager = User::factory()->manager()->create();
        [, $stockItem] = $this->createProductWithStock(10);
        $order = $this->createOrderFor($stockItem, 4);

        $this->assertSame(6, $stockItem->fresh()->quantity);

        $this->actingAs($manager)
            ->post(route('staff.orders.destroy', $order))
            ->assertRedirect(route('staff.orders.index'));

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertSame(10, $stockItem->fresh()->quantity);
    }

    public function test_regular_user_cannot_access_staff_orders(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('staff.orders.index'))->assertForbidden();
        $this->actingAs($user)->get(route('staff.orders.create'))->assertForbidden();
    }

    public function test_user_can_view_only_own_orders(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        [, $stockItem] = $this->createProductWithStock(10);
        $order = $this->createOrderFor($stockItem, 1, $owner);

        $this->actingAs($owner)->get(route('orders.show', $order))->assertOk();
        $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
    }

    public function test_staff_can_view_any_order(): void
    {
        $manager = User::factory()->manager()->create();
        $owner = User::factory()->create();
        [, $stockItem] = $this->createProductWithStock(10);
        $order = $this->createOrderFor($stockItem, 1, $owner);

        $this->actingAs($manager)->get(route('orders.show', $order))->assertOk();
        $this->actingAs($manager)->get(route('staff.orders.index'))->assertOk();
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPayload(StockItem $stockItem, int $quantity): array
    {
        return [
            'customer_last_name' => 'Петров',
            'customer_first_name' => 'Пётр',
            'customer_middle_name' => 'Алексеевич',
            'order_date' => '2026-12-01T12:00',
            'status' => Order::STATUS_NEW,
            'items' => [
                [
                    'stock_item_id' => $stockItem->id,
                    'quantity' => $quantity,
                ],
            ],
        ];
    }

    private function createOrderFor(StockItem $stockItem, int $quantity, ?User $user = null): Order
    {
        $user ??= User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('staff.orders.store'), array_merge(
                $this->orderPayload($stockItem, $quantity),
                ['user_id' => $user->id]
            ));

        return Order::query()->latest('id')->firstOrFail();
    }

    /**
     * @return array{0: Product, 1: StockItem}
     */
    private function createProductWithStock(int $quantity, float $price = 5000): array
    {
        $product = Product::factory()->create(['price' => $price]);
        $size = Size::factory()->create(['value' => 43]);
        $stockItem = StockItem::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size->id,
            'quantity' => $quantity,
        ]);

        return [$product, $stockItem];
    }
}
