@extends('layouts.app')

@section('title', $product->name)
@section('description', Str::limit(strip_tags($product->description), 150))

@section('content')
    @php
        $sortedStock = $product->stockItems->sortBy(fn ($stockItem) => (float) $stockItem->size->value);
        $availableStock = $sortedStock->filter(fn ($stockItem) => $stockItem->quantity > 0)->values();
        $totalQuantity = (int) $product->total_quantity;
        $defaultStockItem = $availableStock->first();
    @endphp

    <div class="container">
        <nav class="breadcrumbs breadcrumbs--page" aria-label="Хлебные крошки">
            <a href="{{ route('home') }}">Главная</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('catalog.index') }}">Каталог</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('catalog.index', ['category' => $product->category->name]) }}">{{ $product->category->name }}</a>
            <span aria-hidden="true">/</span>
            <span>{{ $product->name }}</span>
        </nav>

        <div class="product-page">
            <div class="product-gallery">
                <div class="product-gallery__main">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" width="640" height="520">
                </div>
                @if($totalQuantity <= 3)
                    <p class="stock-warning">
                        <span aria-hidden="true">!</span>
                        @if($totalQuantity === 0)
                            Товар закончился. Загляните в похожие модели ниже.
                        @else
                            Осталось всего {{ $totalQuantity }} {{ plural_ru($totalQuantity, 'пара', 'пары', 'пар') }} — успейте заказать.
                        @endif
                    </p>
                @endif
            </div>

            <div class="product-info">
                <p class="eyebrow">{{ $product->category->name }} · {{ $product->subcategory->name }}</p>
                <h1>{{ $product->name }}</h1>
                <p class="product-brand">Производство: <strong>{{ $product->manufacturer->name }}</strong></p>

                <div class="product-price-row">
                    <span class="product-price">{{ money($product->price) }}</span>
                    @if($totalQuantity > 3)
                        <span class="pill pill--success">В наличии</span>
                    @elseif($totalQuantity > 0)
                        <span class="pill pill--danger">Последние пары</span>
                    @else
                        <span class="pill pill--muted">Нет в наличии</span>
                    @endif
                </div>

                @if($availableStock->isNotEmpty())
                    <form method="post" action="{{ route('cart.add') }}" class="buy-form" data-buy-form>
                        @csrf
                        <fieldset class="sizes-fieldset">
                            <legend>Выберите размер</legend>
                            <div class="size-options">
                                @foreach($sortedStock as $stockItem)
                                    <label class="size-option {{ $stockItem->quantity === 0 ? 'is-disabled' : '' }}">
                                        <input type="radio" name="stock_item_id" value="{{ $stockItem->id }}"
                                               data-quantity="{{ $stockItem->quantity }}"
                                               @checked($defaultStockItem && $defaultStockItem->id === $stockItem->id)
                                               @disabled($stockItem->quantity === 0)>
                                        <span class="size-option__value">{{ size_label($stockItem->size->value) }}</span>
                                        <span class="size-option__stock">
                                            @if($stockItem->quantity === 0)
                                                нет
                                            @else
                                                {{ $stockItem->quantity }} шт.
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="buy-row">
                            <label class="qty-field">
                                <span>Количество</span>
                                <span class="qty-control">
                                    <button type="button" data-qty-step="-1" aria-label="Уменьшить количество">−</button>
                                    <input type="number" name="quantity" value="1" min="1" max="{{ $availableStock->first()->quantity ?? 1 }}" inputmode="numeric" data-qty-input>
                                    <button type="button" data-qty-step="1" aria-label="Увеличить количество">+</button>
                                </span>
                            </label>
                            <div class="buy-total">
                                <span>Итого</span>
                                <strong data-buy-total>{{ money($product->price) }}</strong>
                            </div>
                        </div>

                        @auth
                            <button class="btn btn-primary btn-lg btn-block" type="submit">Добавить в корзину</button>
                        @else
                            <a class="btn btn-primary btn-lg btn-block" href="{{ route('login', ['next' => route('catalog.show', $product, absolute: false)]) }}">
                                Войдите, чтобы заказать
                            </a>
                        @endauth
                    </form>
                @else
                    <div class="out-of-stock">
                        <p>Все размеры этой модели закончились. Посмотрите похожие модели — возможно, там есть ваша пара.</p>
                        <a class="btn btn-outline" href="{{ route('catalog.index', ['category' => $product->category->name]) }}">Перейти в каталог</a>
                    </div>
                @endif

                <dl class="product-details">
                    <div>
                        <dt>Категория</dt>
                        <dd>{{ $product->category->name }} / {{ $product->subcategory->name }}</dd>
                    </div>
                    <div>
                        <dt>Производитель</dt>
                        <dd>{{ $product->manufacturer->name }}</dd>
                    </div>
                    <div>
                        <dt>Размерный ряд</dt>
                        <dd>{{ $sortedStock->map(fn ($stockItem) => size_label($stockItem->size->value))->join(', ') }}</dd>
                    </div>
                    <div>
                        <dt>Доступно для заказа</dt>
                        <dd>{{ $totalQuantity }} {{ plural_ru($totalQuantity, 'пара', 'пары', 'пар') }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="product-description-grid">
            <section class="info-card">
                <h2>Описание</h2>
                <p>{{ $product->description }}</p>
            </section>
            <section class="info-card">
                <h2>Состав и материалы</h2>
                <p>{{ $product->composition }}</p>
            </section>
        </div>

        @if($similar->isNotEmpty())
            <section class="section section--compact">
                <div class="section-head">
                    <div>
                        <p class="eyebrow">Похожие модели</p>
                        <h2>Ещё в категории «{{ $product->subcategory->name }}»</h2>
                    </div>
                </div>
                <div class="product-grid">
                    @foreach($similar as $similarProduct)
                        @include('partials.product-card', ['product' => $similarProduct])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
