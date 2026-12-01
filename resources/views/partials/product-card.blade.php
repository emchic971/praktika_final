@php
    $totalQuantity = (int) ($product->total_quantity ?? $product->stockItems->sum('quantity'));
    $availableSizes = $product->stockItems
        ->filter(fn ($stockItem) => $stockItem->quantity > 0)
        ->sortBy(fn ($stockItem) => (float) $stockItem->size->value);
    $isLowStock = $totalQuantity <= 3;
@endphp

<article class="product-card {{ $isLowStock ? 'product-card--low' : '' }}">
    <a class="product-card__media" href="{{ route('catalog.show', $product) }}" tabindex="-1" aria-hidden="true">
        <img src="{{ $product->image_url }}" alt="" loading="lazy" width="320" height="260">
        @if($isLowStock)
            <span class="low-badge">
                @if($totalQuantity === 0)
                    Нет в наличии
                @else
                    Осталось {{ $totalQuantity }} {{ plural_ru($totalQuantity, 'пара', 'пары', 'пар') }}
                @endif
            </span>
        @endif
    </a>

    <div class="product-card__body">
        <p class="product-card__meta">{{ $product->category->name }} · {{ $product->subcategory->name }}</p>
        <h3 class="product-card__title">
            <a href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a>
        </h3>
        <p class="product-card__brand">{{ $product->manufacturer->name }}</p>

        <div class="size-chips" aria-label="Доступные размеры">
            @forelse($availableSizes->take(6) as $stockItem)
                <span class="size-chip">{{ size_label($stockItem->size->value) }}</span>
            @empty
                <span class="size-chip size-chip--empty">Нет размеров</span>
            @endforelse
            @if($availableSizes->count() > 6)
                <span class="size-chip size-chip--more">+{{ $availableSizes->count() - 6 }}</span>
            @endif
        </div>

        <div class="product-card__footer">
            <span class="price">{{ money($product->price) }}</span>
            <a class="btn btn-primary btn-sm" href="{{ route('catalog.show', $product) }}">Выбрать размер</a>
        </div>
    </div>
</article>
