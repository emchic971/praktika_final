@extends('layouts.app')

@section('title', 'Обувь для всей семьи')
@section('description', 'Чудо Обувь — сеть магазинов обуви. Каталог детской, женской и мужской обуви, актуальное наличие размеров и заказ онлайн.')

@section('content')
    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow">Сеть магазинов «Чудо Обувь»</p>
                <h1 class="hero-title">Обувь, в которой<br><span class="text-accent">хочется ходить</span></h1>
                <p class="hero-lead">
                    Детская, женская и мужская обувь от проверенных фабрик. Смотрите актуальное
                    наличие размеров и заказывайте пару, не выходя из дома.
                </p>
                <div class="hero-actions">
                    <a class="btn btn-primary btn-lg" href="{{ route('catalog.index') }}">Перейти в каталог</a>
                    @guest
                        <a class="btn btn-outline btn-lg" href="{{ route('login') }}">Войти в личный кабинет</a>
                    @endguest
                    @auth
                        <a class="btn btn-outline btn-lg" href="{{ route('profile.index') }}">Мои заказы</a>
                    @endauth
                </div>
                <dl class="hero-stats">
                    <div>
                        <dt>{{ $stats['products'] }}</dt>
                        <dd>{{ plural_ru($stats['products'], 'модель', 'модели', 'моделей') }} в каталоге</dd>
                    </div>
                    <div>
                        <dt>{{ $stats['categories'] }}</dt>
                        <dd>{{ plural_ru($stats['categories'], 'категория', 'категории', 'категорий') }}</dd>
                    </div>
                    <div>
                        <dt>{{ $stats['manufacturers'] }}</dt>
                        <dd>{{ plural_ru($stats['manufacturers'], 'производитель', 'производителя', 'производителей') }}</dd>
                    </div>
                    <div>
                        <dt>от {{ money($stats['min_price']) }}</dt>
                        <dd>стартовая цена</dd>
                    </div>
                </dl>
            </div>
            <div class="hero-art">
                <div class="hero-art__glow"></div>
                <img src="{{ asset('images/logo.png') }}" alt="Логотип «Чудо Обувь»" width="520" height="520">
                <div class="hero-note hero-note--top">
                    <span class="hero-note__icon">✓</span>
                    <span><strong>Примерка</strong><br>в магазине</span>
                </div>
                <div class="hero-note hero-note--bottom">
                    <span class="hero-note__icon">↺</span>
                    <span><strong>Обмен 14 дней</strong><br>без вопросов</span>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow">Направления</p>
                    <h2>Кому подбираем обувь</h2>
                </div>
                <a class="link-arrow" href="{{ route('catalog.index') }}">Весь каталог <span aria-hidden="true">→</span></a>
            </div>
            <div class="category-grid">
                @foreach($categories as $category)
                    <a class="category-card" href="{{ route('catalog.index', ['category' => $category->name]) }}">
                        <div class="category-card__media">
                            @if($category->products->first())
                                <img src="{{ asset('images/products/'.$category->products->first()->image) }}" alt="" loading="lazy">
                            @endif
                        </div>
                        <div class="category-card__body">
                            <h3>{{ $category->name }}</h3>
                            <p>{{ $category->products_count }} {{ plural_ru($category->products_count, 'модель', 'модели', 'моделей') }}</p>
                            <span class="category-card__link">Смотреть <span aria-hidden="true">→</span></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--soft">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow">Выбор покупателей</p>
                    <h2>Популярные модели</h2>
                </div>
                <a class="link-arrow" href="{{ route('catalog.index', ['sort' => 'stock_desc']) }}">Больше моделей <span aria-hidden="true">→</span></a>
            </div>
            <div class="product-grid">
                @foreach($featured as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>

    <section class="section" id="advantages">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow">Почему «Чудо Обувь»</p>
                    <h2>Заботимся о каждом шаге</h2>
                </div>
            </div>
            <div class="advantage-grid">
                <article class="advantage-card">
                    <span class="advantage-icon" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M4 17h16M6 17V9.5a2 2 0 0 1 2-2h3l2 3h3.5a2.5 2.5 0 0 1 0 5H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <h3>Актуальное наличие</h3>
                    <p>Количество пар по каждому размеру обновляется в каталоге. Вы видите только то, что действительно можно заказать.</p>
                </article>
                <article class="advantage-card">
                    <span class="advantage-icon" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M12 21s7-5.4 7-11a7 7 0 1 0-14 0c0 5.6 7 11 7 11Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>
                    </span>
                    <h3>12 магазинов</h3>
                    <p>Примерьте пару в удобном магазине сети или оформите заказ с доставкой по всей России.</p>
                </article>
                <article class="advantage-card">
                    <span class="advantage-icon" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="m8 7-4 5 4 5m8-10 4 5-4 5M13 5l-2 14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <h3>Подбор размера</h3>
                    <p>Подскажем, как измерить стопу и выбрать размер, если вы заказываете обувь впервые.</p>
                </article>
                <article class="advantage-card">
                    <span class="advantage-icon" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M12 3 4 7v6c0 4.4 3.4 7.4 8 8 4.6-.6 8-3.6 8-8V7l-8-4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <h3>Гарантия качества</h3>
                    <p>Работаем только с проверенными производителями. На каждую пару — гарантия и чек.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="container">
        <div class="cta-banner">
            <div>
                <h2>Не знаете, с чего начать?</h2>
                <p>Откройте каталог — там есть фильтры по категории, производителю и размеру. А в личном кабинете сохраняется история заказов.</p>
            </div>
            <div class="cta-banner__actions">
                <a class="btn btn-primary btn-lg" href="{{ route('catalog.index') }}">Подобрать пару</a>
                @guest
                    <a class="btn btn-white btn-lg" href="{{ route('login') }}">Войти</a>
                @endguest
            </div>
        </div>
    </section>
@endsection
