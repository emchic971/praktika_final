<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\Size;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const SORT_OPTIONS = [
        'name_asc' => 'По названию (А–Я)',
        'price_asc' => 'Сначала дешевле',
        'price_desc' => 'Сначала дороже',
        'stock_desc' => 'По наличию',
        'new_first' => 'Сначала новые',
    ];

    /**
     * @var array<string, string>
     */
    private const STOCK_OPTIONS = [
        '' => 'Любое наличие',
        'in' => 'В наличии',
        'low' => 'Заканчивается (≤ 3)',
        'out' => 'Нет в наличии',
    ];

    public function home(): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->with(['products' => fn ($query) => $query->select('id', 'category_id', 'image')->oldest('id')->limit(1)])
            ->orderBy('name')
            ->get();

        $featured = Product::query()
            ->with(['category', 'subcategory', 'manufacturer', 'stockItems.size'])
            ->withSum('stockItems as total_quantity', 'quantity')
            ->withSum('orderItems as sold_quantity', 'quantity')
            ->orderByDesc('sold_quantity')
            ->orderByDesc('total_quantity')
            ->limit(4)
            ->get();

        $stats = [
            'products' => Product::count(),
            'categories' => Category::count(),
            'manufacturers' => Manufacturer::count(),
            'min_price' => Product::min('price'),
        ];

        return view('home', compact('categories', 'featured', 'stats'));
    }

    public function index(Request $request): View
    {
        $canFilter = true;
        $filters = $this->filters($request, $canFilter);

        $products = Product::query()
            ->with(['category', 'subcategory', 'manufacturer', 'stockItems.size'])
            ->withSum('stockItems as total_quantity', 'quantity')
            ->when($canFilter && $filters['q'] !== '', function ($query) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->where('name', 'ilike', $term)
                        ->orWhere('description', 'ilike', $term)
                        ->orWhereHas('manufacturer', fn ($manufacturer) => $manufacturer->where('name', 'ilike', $term));
                });
            })
            ->when($canFilter && $filters['category'] !== '', fn ($query) => $query->whereHas(
                'category',
                fn ($category) => $category->where('name', $filters['category'])
            ))
            ->when($canFilter && $filters['subcategory'] !== '', fn ($query) => $query->whereHas(
                'subcategory',
                fn ($subcategory) => $subcategory->where('name', $filters['subcategory'])
            ))
            ->when($canFilter && $filters['manufacturer'] !== '', fn ($query) => $query->whereHas(
                'manufacturer',
                fn ($manufacturer) => $manufacturer->where('name', $filters['manufacturer'])
            ))
            ->when($canFilter && $filters['size'] !== '', function ($query) use ($filters): void {
                $size = (float) str_replace(',', '.', $filters['size']);
                $query->whereHas('stockItems', function ($stockQuery) use ($size): void {
                    $stockQuery->where('quantity', '>', 0)
                        ->whereHas('size', fn ($sizeQuery) => $sizeQuery->where('value', $size));
                });
            })
            ->when($canFilter && $filters['stock'] !== '', function ($query) use ($filters): void {
                $stockExpression = '(select coalesce(sum(stock_items.quantity), 0) from stock_items where stock_items.product_id = products.id)';

                match ($filters['stock']) {
                    'in' => $query->whereRaw("{$stockExpression} > 0"),
                    'low' => $query->whereRaw("{$stockExpression} between 1 and 3"),
                    'out' => $query->whereRaw("{$stockExpression} = 0"),
                    default => null,
                };
            })
            ->tap(fn ($query) => $this->applySorting($query, $canFilter ? $filters['sort'] : 'name_asc'))
            ->get();

        $categories = Category::query()->withCount('products')->orderBy('name')->get();
        $subcategories = Subcategory::query()->with('category')->orderBy('name')->get();
        $manufacturers = Manufacturer::query()->withCount('products')->orderBy('name')->get();
        $sizes = Size::query()
            ->whereHas('stockItems', fn ($query) => $query->where('quantity', '>', 0))
            ->orderBy('value')
            ->get();

        return view('catalog.index', [
            'products' => $products,
            'filters' => $filters,
            'canFilter' => $canFilter,
            'categories' => $categories,
            'subcategories' => $subcategories,
            'manufacturers' => $manufacturers,
            'sizes' => $sizes,
            'sortOptions' => self::SORT_OPTIONS,
            'stockOptions' => self::STOCK_OPTIONS,
        ]);
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'subcategory', 'manufacturer', 'stockItems.size'])
            ->loadSum('stockItems as total_quantity', 'quantity');

        $similar = Product::query()
            ->where('subcategory_id', $product->subcategory_id)
            ->whereKeyNot($product->id)
            ->with(['category', 'subcategory', 'manufacturer', 'stockItems.size'])
            ->withSum('stockItems as total_quantity', 'quantity')
            ->orderByDesc('total_quantity')
            ->limit(4)
            ->get();

        return view('catalog.show', compact('product', 'similar'));
    }

    /**
     * @return array{q: string, category: string, subcategory: string, manufacturer: string, size: string, stock: string, sort: string}
     */
    private function filters(Request $request, bool $canFilter): array
    {
        $defaults = [
            'q' => '',
            'category' => '',
            'subcategory' => '',
            'manufacturer' => '',
            'size' => '',
            'stock' => '',
            'sort' => 'name_asc',
        ];

        if (! $canFilter) {
            return $defaults;
        }

        $stock = $request->string('stock')->toString();
        $sort = $request->string('sort')->toString();

        return [
            'q' => mb_substr(trim($request->string('q')->toString()), 0, 100),
            'category' => trim($request->string('category')->toString()),
            'subcategory' => trim($request->string('subcategory')->toString()),
            'manufacturer' => trim($request->string('manufacturer')->toString()),
            'size' => trim($request->string('size')->toString()),
            'stock' => array_key_exists($stock, self::STOCK_OPTIONS) ? $stock : '',
            'sort' => array_key_exists($sort, self::SORT_OPTIONS) ? $sort : 'name_asc',
        ];
    }

    private function applySorting($query, string $sort): void
    {
        $stockExpression = '(select coalesce(sum(stock_items.quantity), 0) from stock_items where stock_items.product_id = products.id)';

        match ($sort) {
            'price_asc' => $query->orderBy('price')->orderBy('name'),
            'price_desc' => $query->orderByDesc('price')->orderBy('name'),
            'stock_desc' => $query->orderByRaw("{$stockExpression} desc")->orderBy('name'),
            'new_first' => $query->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderBy('name'),
        };
    }
}
