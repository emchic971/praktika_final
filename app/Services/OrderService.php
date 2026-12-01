<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Оформляет заказ авторизованного покупателя из корзины.
     *
     * @param  array{last_name: string, first_name: string, middle_name?: string|null}  $customer
     */
    public function placeFromCart(User $user, array $customer): Order
    {
        return DB::transaction(function () use ($user, $customer): Order {
            $rows = $user->cartItems()
                ->get()
                ->map(fn ($item): array => [
                    'stock_item_id' => $item->stock_item_id,
                    'quantity' => $item->quantity,
                ])
                ->all();

            if ($rows === []) {
                throw ValidationException::withMessages([
                    'cart' => 'Корзина пуста. Добавьте товары перед оформлением заказа.',
                ]);
            }

            $order = Order::create([
                'user_id' => $user->id,
                'customer_last_name' => $customer['last_name'],
                'customer_first_name' => $customer['first_name'],
                'customer_middle_name' => $customer['middle_name'] ?? '',
                'order_date' => now(),
                'status' => Order::STATUS_NEW,
                'total' => 0,
                'stock_applied' => true,
            ]);

            $this->writeItems($order, $rows);

            $user->cartItems()->delete();

            return $order->load('items');
        });
    }

    /**
     * Создаёт заказ сотрудником (менеджером или администратором).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array{stock_item_id: int|string, quantity: int|string}>  $rows
     */
    public function createForStaff(array $data, array $rows): Order
    {
        return DB::transaction(function () use ($data, $rows): Order {
            $order = Order::create([
                'user_id' => $data['user_id'] ?? null,
                'customer_last_name' => $data['customer_last_name'],
                'customer_first_name' => $data['customer_first_name'],
                'customer_middle_name' => $data['customer_middle_name'] ?? '',
                'order_date' => Carbon::parse($data['order_date']),
                'status' => $data['status'] ?? Order::STATUS_NEW,
                'total' => 0,
                'stock_applied' => true,
            ]);

            $this->writeItems($order, $rows);

            return $order->load('items');
        });
    }

    /**
     * Обновляет заказ: возвращает старые позиции на склад и списывает новые.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array{stock_item_id: int|string, quantity: int|string}>  $rows
     */
    public function updateForStaff(Order $order, array $data, array $rows): Order
    {
        return DB::transaction(function () use ($order, $data, $rows): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $locked->load('items');

            $priceOverrides = $locked->items
                ->whereNotNull('stock_item_id')
                ->pluck('unit_price', 'stock_item_id')
                ->map(fn ($price): float => (float) $price)
                ->all();

            $this->restoreStock($locked);
            $locked->items()->delete();

            $locked->fill([
                'user_id' => $data['user_id'] ?? null,
                'customer_last_name' => $data['customer_last_name'],
                'customer_first_name' => $data['customer_first_name'],
                'customer_middle_name' => $data['customer_middle_name'] ?? '',
                'order_date' => Carbon::parse($data['order_date']),
                'status' => $data['status'] ?? $locked->status,
                'stock_applied' => true,
            ])->save();

            $this->writeItems($locked, $rows, $priceOverrides);

            return $locked->load('items');
        });
    }

    /**
     * Удаляет заказ и возвращает зарезервированный товар на склад.
     */
    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $locked->load('items');
            $this->restoreStock($locked);
            $locked->delete();
        });
    }

    /**
     * Создаёт строки заказа и списывает остатки.
     *
     * @param  array<int, array{stock_item_id: int|string, quantity: int|string}>  $rows
     * @param  array<int, float>  $priceOverrides
     */
    private function writeItems(Order $order, array $rows, array $priceOverrides = []): void
    {
        $normalized = $this->normalizeRows($rows);

        /** @var Collection<int, StockItem> $stockItems */
        $stockItems = StockItem::query()
            ->with(['product', 'size'])
            ->whereIn('id', array_keys($normalized))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($stockItems->count() !== count($normalized)) {
            throw ValidationException::withMessages([
                'items' => 'Одна из выбранных товарных позиций больше не существует.',
            ]);
        }

        $total = 0.0;

        foreach ($normalized as $stockItemId => $quantity) {
            $stockItem = $stockItems->get($stockItemId);

            if ($stockItem->quantity < $quantity) {
                throw ValidationException::withMessages([
                    'items' => sprintf(
                        'Недостаточно товара «%s» размера %s: доступно %d.',
                        $stockItem->product->name,
                        size_label($stockItem->size->value),
                        $stockItem->quantity,
                    ),
                ]);
            }

            $unitPrice = (float) ($priceOverrides[$stockItemId] ?? $stockItem->product->price);
            $lineTotal = round($unitPrice * $quantity, 2);

            OrderItem::create([
                'order_id' => $order->id,
                'stock_item_id' => $stockItem->id,
                'product_name' => $stockItem->product->name,
                'size_value' => $stockItem->size->value,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ]);

            $stockItem->decrement('quantity', $quantity);
            $total += $lineTotal;
        }

        $order->forceFill(['total' => round($total, 2)])->save();
    }

    /**
     * @param  array<int, array{stock_item_id: int|string, quantity: int|string}>  $rows
     * @return array<int, int>
     */
    private function normalizeRows(array $rows): array
    {
        $normalized = [];

        foreach ($rows as $row) {
            $stockItemId = (int) ($row['stock_item_id'] ?? 0);
            $quantity = (int) ($row['quantity'] ?? 0);

            if ($stockItemId < 1 || $quantity < 1) {
                throw ValidationException::withMessages([
                    'items' => 'Укажите товар, размер и количество для каждой позиции заказа.',
                ]);
            }

            $normalized[$stockItemId] = ($normalized[$stockItemId] ?? 0) + $quantity;
        }

        if ($normalized === []) {
            throw ValidationException::withMessages([
                'items' => 'Добавьте хотя бы одну товарную позицию в заказ.',
            ]);
        }

        return $normalized;
    }

    /**
     * Возвращает позиции заказа на склад, если они были списаны.
     */
    private function restoreStock(Order $order): void
    {
        if (! $order->stock_applied) {
            return;
        }

        foreach ($order->items as $item) {
            if ($item->stock_item_id === null) {
                continue;
            }

            StockItem::query()
                ->whereKey($item->stock_item_id)
                ->increment('quantity', $item->quantity);
        }
    }
}
