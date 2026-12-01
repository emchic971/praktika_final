@extends('layouts.app')

@section('title', 'Корзина')

@section('content')
    <div class="container page-head">
        <div>
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="{{ route('home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <span>Корзина</span>
            </nav>
            <h1>Корзина</h1>
            <p class="page-lead">Проверьте состав заказа и количество пар перед оформлением.</p>
        </div>
        <div class="page-head__aside">
            <span class="pill" data-cart-pairs-head>{{ $count }} {{ plural_ru($count, 'пара', 'пары', 'пар') }}</span>
        </div>
    </div>

    <div class="container">
        @if($errors->any())
            <div class="alert alert--error" role="alert">
                <strong>Не удалось оформить заказ.</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($items->isEmpty())
            <div class="empty-state empty-state--large">
                <span class="empty-state__icon" aria-hidden="true">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none"><path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6h6.9a2 2 0 0 0 2-1.6L20 8H6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.2" fill="currentColor"/><circle cx="17" cy="20" r="1.2" fill="currentColor"/></svg>
                </span>
                <h2>Корзина пока пуста</h2>
                <p>Выберите модель и размер в каталоге — мы сохраним выбранное здесь.</p>
                <a class="btn btn-primary" href="{{ route('catalog.index') }}">Перейти в каталог</a>
            </div>
        @else
            <div class="cart-layout">
                <section class="cart-list" aria-label="Товары в корзине">
                    @foreach($items as $item)
                        @php
                            $stockItem = $item->stockItem;
                            $product = $stockItem->product;
                            $lineTotal = (float) $product->price * $item->quantity;
                        @endphp
                        <article class="cart-row" data-cart-row data-stock-item="{{ $stockItem->id }}" data-price="{{ (float) $product->price }}">
                            <a class="cart-row__media" href="{{ route('catalog.show', $product) }}">
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" width="160" height="130" loading="lazy">
                            </a>
                            <div class="cart-row__info">
                                <p class="cart-row__meta">{{ $product->category->name }} · {{ $product->manufacturer->name }}</p>
                                <h2 class="cart-row__title"><a href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a></h2>
                                <p class="cart-row__size">Размер: <strong>{{ size_label($stockItem->size->value) }}</strong></p>
                                <p class="cart-row__stock">Доступно: {{ $stockItem->quantity }} {{ plural_ru($stockItem->quantity, 'пара', 'пары', 'пар') }}</p>
                            </div>
                            <div class="cart-row__price">
                                <span>{{ money($product->price) }}</span>
                                <small>за пару</small>
                            </div>
                            <div class="cart-row__qty">
                                <label class="qty-control qty-control--small">
                                    <button type="button" data-cart-step="-1" aria-label="Уменьшить количество">−</button>
                                    <input type="number" value="{{ $item->quantity }}" min="1" max="{{ $stockItem->quantity }}" inputmode="numeric"
                                           data-cart-qty data-stock-item="{{ $stockItem->id }}" aria-label="Количество">
                                    <button type="button" data-cart-step="1" aria-label="Увеличить количество">+</button>
                                </label>
                                <button class="link-danger" type="button" data-cart-remove data-stock-item="{{ $stockItem->id }}">Удалить</button>
                            </div>
                            <div class="cart-row__total" data-line-total>{{ money($lineTotal) }}</div>
                        </article>
                    @endforeach
                </section>

                <aside class="cart-summary" aria-label="Итоги заказа">
                    <h2>Итого</h2>
                    <dl class="summary-list">
                        <div>
                            <dt>Товаров</dt>
                            <dd data-cart-pairs="{{ $count }}">{{ $count }} {{ plural_ru($count, 'пара', 'пары', 'пар') }}</dd>
                        </div>
                        <div>
                            <dt>Доставка</dt>
                            <dd>Бесплатно</dd>
                        </div>
                        <div class="summary-list__total">
                            <dt>К оплате</dt>
                            <dd data-cart-total>{{ money($total) }}</dd>
                        </div>
                    </dl>
                    <a class="btn btn-primary btn-lg btn-block" href="{{ route('checkout.index') }}">Перейти к оформлению</a>
                    <a class="btn btn-ghost btn-block" href="{{ route('catalog.index') }}">Продолжить покупки</a>
                    <p class="cart-summary__note">Оплата при получении. Все взаиморасчёты — в рублях.</p>
                </aside>
            </div>
        @endif
    </div>
@endsection
