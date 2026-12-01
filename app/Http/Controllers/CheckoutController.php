<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\CartItem;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $items = CartItem::query()
            ->with(['stockItem.product', 'stockItem.size'])
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at')
            ->get();

        if ($items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Корзина пуста. Добавьте товары перед оформлением заказа.');
        }

        $total = $items->sum(
            fn (CartItem $item): float => (float) $item->stockItem->product->price * $item->quantity
        );

        return view('checkout.index', [
            'items' => $items,
            'total' => (float) $total,
        ]);
    }

    public function store(CheckoutRequest $request, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validated();

        $order = $orderService->placeFromCart($request->user(), [
            'last_name' => $validated['customer_last_name'],
            'first_name' => $validated['customer_first_name'],
            'middle_name' => $validated['customer_middle_name'] ?? '',
        ]);

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Заказ №{$order->id} успешно оформлен. Мы свяжемся с вами для подтверждения.");
    }
}
