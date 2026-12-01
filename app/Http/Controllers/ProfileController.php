<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->withCount('items')
            ->orderByDesc('order_date')
            ->get();

        return view('profile.index', [
            'user' => $request->user(),
            'orders' => $orders,
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()
            ->route('profile.index')
            ->with('status', 'Личные данные сохранены.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.current_password' => 'Текущий пароль указан неверно.',
            'password.min' => 'Новый пароль должен содержать не менее 6 символов.',
            'password.confirmed' => 'Пароли не совпадают.',
        ]);

        $request->user()->update(['password' => $validated['password']]);

        return redirect()
            ->route('profile.index')
            ->with('status', 'Пароль успешно изменён.');
    }

    public function showOrder(Request $request, Order $order): View
    {
        $user = $request->user();

        if (! $user->isStaff() && $order->user_id !== $user->id) {
            abort(403, 'У вас нет доступа к этому заказу.');
        }

        $order->load(['items', 'user']);

        return view('orders.show', [
            'order' => $order,
            'fromStaff' => $user->isStaff(),
        ]);
    }
}
