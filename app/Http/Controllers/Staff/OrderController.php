<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Order::STATUSES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $filters = [
            'q' => trim((string) ($validated['q'] ?? '')),
            'status' => (string) ($validated['status'] ?? ''),
            'date_from' => (string) ($validated['date_from'] ?? ''),
            'date_to' => (string) ($validated['date_to'] ?? ''),
        ];

        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->withSum('items as items_quantity', 'quantity')
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->whereRaw('orders.id::text ilike ?', [$term])
                        ->orWhereRaw(
                            "(customer_last_name || ' ' || customer_first_name || ' ' || customer_middle_name) ilike ?",
                            [$term]
                        );
                });
            })
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['date_from'] !== '', fn ($query) => $query->whereDate('order_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($query) => $query->whereDate('order_date', '<=', $filters['date_to']))
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        $statusCounts = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('staff.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => Order::STATUSES,
            'statusCounts' => $statusCounts,
            'totalCount' => Order::count(),
        ]);
    }

    public function create(): View
    {
        return view('staff.orders.form', [
            'order' => null,
            'users' => $this->users(),
            'statuses' => Order::STATUSES,
        ]);
    }

    public function store(OrderRequest $request, OrderService $orderService): RedirectResponse
    {
        $order = $orderService->createForStaff(
            $this->orderData($request),
            $this->itemRows($request),
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Заказ №{$order->id} создан.");
    }

    public function edit(Order $order): View
    {
        $order->load('items');

        return view('staff.orders.form', [
            'order' => $order,
            'users' => $this->users(),
            'statuses' => Order::STATUSES,
        ]);
    }

    public function update(OrderRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $orderService->updateForStaff(
            $order,
            $this->orderData($request),
            $this->itemRows($request),
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Заказ №{$order->id} обновлён. Остатки пересчитаны.");
    }

    public function destroy(Order $order, OrderService $orderService): RedirectResponse
    {
        $orderService->delete($order);

        return redirect()
            ->route('staff.orders.index')
            ->with('status', "Заказ №{$order->id} удалён, товары возвращены на склад.");
    }

    public function products(): JsonResponse
    {
        $products = Product::query()
            ->with(['manufacturer', 'stockItems.size'])
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'manufacturer' => $product->manufacturer->name,
                'price' => (float) $product->price,
                'sizes' => $product->stockItems
                    ->sortBy(fn ($stockItem) => (float) $stockItem->size->value)
                    ->map(fn ($stockItem): array => [
                        'stock_item_id' => $stockItem->id,
                        'label' => size_label($stockItem->size->value),
                        'quantity' => $stockItem->quantity,
                    ])
                    ->values(),
            ]);

        return response()->json($products);
    }

    /**
     * @return Collection<int, User>
     */
    private function users()
    {
        return User::query()->orderBy('last_name')->orderBy('first_name')->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function orderData(OrderRequest $request): array
    {
        $validated = $request->validated();

        return [
            'user_id' => $validated['user_id'] ?? null,
            'customer_last_name' => $validated['customer_last_name'],
            'customer_first_name' => $validated['customer_first_name'],
            'customer_middle_name' => $validated['customer_middle_name'] ?? '',
            'order_date' => Carbon::parse($validated['order_date']),
            'status' => $validated['status'],
        ];
    }

    /**
     * @return array<int, array{stock_item_id: int|string, quantity: int|string}>
     */
    private function itemRows(OrderRequest $request): array
    {
        return array_values($request->validated('items'));
    }
}
