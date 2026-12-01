<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Size;
use App\Models\StockItem;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seed = $this->loadSeed();

        DB::transaction(function () use ($seed): void {
            $this->seedUsers($seed['users']);
            $this->seedCatalog($seed);
            $this->seedOrders($seed['orders']);
        });

        $this->command?->info(sprintf(
            'Загружено: %d товаров, %d складских позиций, %d пользователей, %d заказов.',
            Product::count(),
            StockItem::count(),
            User::count(),
            Order::count(),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function loadSeed(): array
    {
        $path = base_path('data/seed.json');

        if (! is_file($path)) {
            throw new RuntimeException(
                'Не найден файл data/seed.json. Запустите python scripts/export_seed.py.'
            );
        }

        $seed = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        return is_array($seed) ? $seed : [];
    }

    /**
     * @param  array<int, array<string, string>>  $users
     */
    private function seedUsers(array $users): void
    {
        $passwordHash = Hash::make('123456');

        foreach ($users as $user) {
            User::create([
                'last_name' => $user['last_name'],
                'first_name' => $user['first_name'],
                'middle_name' => $user['middle_name'],
                'login' => $user['login'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'password' => $passwordHash,
                'role' => $user['role'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $seed
     */
    private function seedCatalog(array $seed): void
    {
        foreach ($seed['sizes'] as $value) {
            Size::create(['value' => $value]);
        }

        foreach ($seed['products'] as $product) {
            $category = Category::firstOrCreate(['name' => $product['category']]);
            $subcategory = Subcategory::firstOrCreate([
                'category_id' => $category->id,
                'name' => $product['subcategory'],
            ]);
            $manufacturer = Manufacturer::firstOrCreate(['name' => $product['manufacturer']]);

            Product::create([
                'category_id' => $category->id,
                'subcategory_id' => $subcategory->id,
                'manufacturer_id' => $manufacturer->id,
                'name' => $product['name'],
                'image' => $product['image'],
                'description' => $product['description'],
                'composition' => $product['composition'],
                'price' => $product['price'],
            ]);
        }

        $products = Product::all()->keyBy(fn (Product $product): string => $product->name.'|'.$product->manufacturer->name);
        $sizes = Size::all()->keyBy(fn (Size $size): string => (string) (float) $size->value);

        foreach ($seed['stock'] as $item) {
            $product = $products->get($item['product_name'].'|'.$item['manufacturer']);
            $size = $sizes->get((string) (float) $item['size']);

            if ($product === null || $size === null) {
                throw new RuntimeException("Не найдена складская позиция: {$item['product_name']} / {$item['size']}");
            }

            StockItem::create([
                'product_id' => $product->id,
                'size_id' => $size->id,
                'quantity' => $item['quantity'],
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $orders
     */
    private function seedOrders(array $orders): void
    {
        $users = User::all()->keyBy('login');
        $stockItems = StockItem::query()
            ->with(['product.manufacturer', 'size'])
            ->get()
            ->keyBy(fn (StockItem $stockItem): string => $stockItem->product->name.'|'.$stockItem->product->manufacturer->name.'|'.(float) $stockItem->size->value);

        foreach ($orders as $order) {
            $total = 0.0;

            foreach ($order['items'] as $item) {
                $total += (float) $item['unit_price'] * (int) $item['quantity'];
            }

            $user = $order['user_login'] === null ? null : $users->get($order['user_login']);

            $createdOrder = Order::create([
                'user_id' => $user?->id,
                'customer_last_name' => $order['last_name'],
                'customer_first_name' => $order['first_name'],
                'customer_middle_name' => $order['middle_name'],
                'order_date' => Carbon::parse($order['date'].' 12:00', 'Europe/Moscow'),
                'status' => $order['status'],
                'total' => $total,
                'stock_applied' => false,
            ]);

            foreach ($order['items'] as $item) {
                $key = $item['product_name'].'|'.$item['manufacturer'].'|'.(float) $item['size'];
                $stockItem = $stockItems->get($key);

                if ($stockItem === null) {
                    throw new RuntimeException("Не найдена позиция заказа: {$key}");
                }

                $lineTotal = (float) $item['unit_price'] * (int) $item['quantity'];

                $createdOrder->items()->create([
                    'stock_item_id' => $stockItem->id,
                    'product_name' => $item['product_name'],
                    'size_value' => $item['size'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $lineTotal,
                ]);
            }
        }
    }
}
