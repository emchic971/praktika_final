<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#D2F6E7">
    <title>@yield('title', 'Обувь для всей семьи') — Чудо Обувь</title>
    <meta name="description" content="@yield('description', 'Чудо Обувь — сеть магазинов обуви для всей семьи. Каталог, наличие размеров и online-заказ.')">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="@yield('body_class')">
<a class="skip-link" href="#main">Перейти к содержимому</a>

@php
    $headerCartCount = auth()->check() ? (int) auth()->user()->cartItems()->sum('quantity') : 0;
@endphp

<header class="site-header" data-header>
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Чудо Обувь — на главную">
            <img class="brand-logo" src="{{ asset('images/logo.png') }}" alt="Логотип «Чудо Обувь»" width="52" height="52">
            <span class="brand-text">
                <span class="brand-name">Чудо Обувь</span>
                <span class="brand-tagline">сеть магазинов обуви</span>
            </span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav" data-nav-toggle>
            <span class="nav-toggle__line"></span>
            <span class="nav-toggle__line"></span>
            <span class="nav-toggle__line"></span>
            <span class="sr-only">Открыть меню</span>
        </button>

        <nav class="main-nav" id="main-nav" aria-label="Основная навигация">
            <a class="nav-link {{ request()->routeIs('home', 'catalog.*') ? 'is-active' : '' }}" href="{{ route('catalog.index') }}">Каталог</a>
            @auth
                @if(auth()->user()->isStaff())
                    <a class="nav-link {{ request()->routeIs('staff.orders.*') ? 'is-active' : '' }}" href="{{ route('staff.orders.index') }}">Заказы</a>
                @endif
                <a class="nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}" href="{{ route('profile.index') }}">Профиль</a>
            @endauth
        </nav>

        <div class="header-actions">
            <a class="cart-link" href="{{ auth()->check() ? route('cart.index') : route('login', ['next' => route('cart.index', absolute: false)]) }}" aria-label="Корзина">
                <svg class="icon" width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6h6.9a2 2 0 0 0 2-1.6L20 8H6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="10" cy="20" r="1.3" fill="currentColor"/>
                    <circle cx="17" cy="20" r="1.3" fill="currentColor"/>
                </svg>
                <span class="cart-count" data-cart-count data-empty="{{ $headerCartCount === 0 ? 'true' : 'false' }}">{{ $headerCartCount }}</span>
                <span class="cart-label">Корзина</span>
            </a>

            @auth
                <div class="user-chip">
                    <span class="avatar" aria-hidden="true">{{ initials(auth()->user()->last_name, auth()->user()->first_name) }}</span>
                    <span class="user-chip__text">
                        <a href="{{ route('profile.index') }}">{{ auth()->user()->short_name }}</a>
                        <small>{{ auth()->user()->roleLabel() }}</small>
                    </span>
                </div>
                <form class="logout-form" method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">Выйти</button>
                </form>
            @else
                <a class="btn btn-outline btn-sm" href="{{ route('login') }}">Войти</a>
            @endauth
        </div>
    </div>
</header>

@include('partials.flash')

<main id="main" class="site-main">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <img class="footer-logo" src="{{ asset('images/logo.png') }}" alt="Чудо Обувь" width="64" height="64">
            <p>Сеть магазинов обуви для всей семьи. Подбираем пару, в которой удобно каждый день.</p>
            <p class="footer-note">Работаем с 2014 года · 12 магазинов в 6 городах</p>
        </div>
        <div class="footer-column">
            <h3>Каталог</h3>
            <a href="{{ route('catalog.index') }}">Все модели</a>
            <a href="{{ route('catalog.index', ['category' => 'Детская обувь']) }}">Детская обувь</a>
            <a href="{{ route('catalog.index', ['category' => 'Женская обувь']) }}">Женская обувь</a>
            <a href="{{ route('catalog.index', ['category' => 'Мужская обувь']) }}">Мужская обувь</a>
        </div>
        <div class="footer-column">
            <h3>Покупателям</h3>
            <a href="{{ route('home') }}#advantages">Доставка и примерка</a>
            <a href="{{ route('home') }}#advantages">Обмен и возврат</a>
            @auth
                <a href="{{ route('profile.index') }}">Мои заказы</a>
            @else
                <a href="{{ route('login') }}">Вход в личный кабинет</a>
            @endauth
        </div>
        <div class="footer-column">
            <h3>Контакты</h3>
            <a href="tel:+78005553535">8 (800) 555-35-35</a>
            <a href="mailto:hello@chudo-obuv.ru">hello@chudo-obuv.ru</a>
            <span>Ежедневно с 9:00 до 21:00</span>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© {{ date('Y') }} Торговая компания «Чудо Обувь». Учебный проект.</span>
        <span>Все взаиморасчёты — в рублях.</span>
    </div>
</footer>
</body>
</html>
