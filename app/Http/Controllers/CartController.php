<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        [$items, $total, $count] = $this->cartData($request->user());

        return view('cart.index', [
            'items' => $items,
            'total' => $total,
            'count' => $count,
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'stock_item_id' => ['required', 'integer', 'exists:stock_items,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $stockItem = StockItem::query()->with(['product', 'size'])->findOrFail($validated['stock_item_id']);

        if ($stockItem->quantity < 1) {
            return back()->with('error', 'Этой позиции нет в наличии. Выберите другой размер.');
        }

        $cartItem = CartItem::query()->firstOrNew([
            'user_id' => $request->user()->id,
            'stock_item_id' => $stockItem->id,
        ]);

        $currentQuantity = (int) ($cartItem->quantity ?? 0);
        $newQuantity = min($currentQuantity + $validated['quantity'], $stockItem->quantity);

        if ($newQuantity === $currentQuantity) {
            return back()->with('error', 'В корзине уже максимальное доступное количество этой позиции.');
        }

        $cartItem->quantity = $newQuantity;
        $cartItem->save();

        $message = sprintf(
            'Товар «%s» размера %s добавлен в корзину.',
            $stockItem->product->name,
            size_label($stockItem->size->value),
        );

        return redirect()->route('cart.index')->with('status', $message);
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'stock_item_id' => ['required', 'integer', 'exists:stock_items,id'],
            'quantity' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $cartItem = CartItem::query()
            ->where('user_id', $request->user()->id)
            ->where('stock_item_id', $validated['stock_item_id'])
            ->firstOrFail();

        $stockItem = StockItem::query()->findOrFail($cartItem->stock_item_id);
        $quantity = (int) $validated['quantity'];

        if ($quantity < 1 || $stockItem->quantity < 1) {
            $cartItem->delete();
        } else {
            $cartItem->update([
                'quantity' => min($quantity, $stockItem->quantity),
            ]);
        }

        [, $total, $count] = $this->cartData($request->user());
        $lineTotal = $cartItem->exists
            ? (float) $cartItem->stockItem->product->price * $cartItem->quantity
            : 0.0;

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'quantity' => $cartItem->exists ? $cartItem->quantity : 0,
                'line_total' => $lineTotal,
                'total' => $total,
                'cart_count' => $count,
                'removed' => ! $cartItem->exists,
            ]);
        }

        return back()->with('status', 'Количество обновлено.');
    }

    public function remove(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'stock_item_id' => ['required', 'integer', 'exists:stock_items,id'],
        ]);

        CartItem::query()
            ->where('user_id', $request->user()->id)
            ->where('stock_item_id', $validated['stock_item_id'])
            ->delete();

        if ($request->expectsJson()) {
            [, $total, $count] = $this->cartData($request->user());

            return response()->json([
                'ok' => true,
                'removed' => true,
                'total' => $total,
                'cart_count' => $count,
            ]);
        }

        return back()->with('status', 'Товар удалён из корзины.');
    }

    /**
     * @return array{0: Collection<int, CartItem>, 1: float, 2: int}
     */
    private function cartData(User $user): array
    {
        $items = CartItem::query()
            ->with(['stockItem.product', 'stockItem.size'])
            ->where('user_id', $user->id)
            ->orderBy('created_at')
            ->get();

        $total = $items->sum(
            fn (CartItem $item): float => (float) $item->stockItem->product->price * $item->quantity
        );

        return [$items, (float) $total, (int) $items->sum('quantity')];
    }
}
