@extends('layouts.app')

@section('title', 'Каталог обуви')
@section('description', 'Каталог обуви «Чудо Обувь»: фильтры по категории, производителю и размеру, актуальное наличие.')

@section('content')
    <div class="container page-head">
        <div>
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="{{ route('home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <span>Каталог</span>
            </nav>
            <h1>Каталог обуви</h1>
            <p class="page-lead">Выберите модель и размер — в каталоге показано реальное количество пар, доступных для заказа.</p>
        </div>
        <div class="page-head__aside">
            <span class="pill">{{ $products->count() }} {{ plural_ru($products->count(), 'модель', 'модели', 'моделей') }}</span>
        </div>
    </div>

    <form class="container catalog-layout" method="get" action="{{ route('catalog.index') }}" data-filter-form>
        <aside class="filters" aria-label="Фильтры каталога">
            <div class="filters__head">
                <h2>Фильтры</h2>
                @if(collect($filters)->except('sort')->filter()->isNotEmpty())
                    <a class="filters__reset" href="{{ route('catalog.index') }}">Сбросить</a>
                @endif
            </div>

            <label class="field">
                <span class="field__label">Поиск</span>
                <span class="search-input">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.8"/>
                        <path d="m16 16 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Название или производитель" autocomplete="off">
                </span>
            </label>

            <label class="field">
                <span class="field__label">Категория</span>
                <select name="category" data-filter-category>
                    <option value="">Все категории</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->name }}" @selected($filters['category'] === $category->name)>{{ $category->name }} ({{ $category->products_count }})</option>
                    @endforeach
                </select>
            </label>

            <label class="field">
                <span class="field__label">Подкатегория</span>
                <select name="subcategory" data-filter-subcategory>
                    <option value="">Все подкатегории</option>
                    @foreach($subcategories as $subcategory)
                        <option value="{{ $subcategory->name }}" data-category="{{ $subcategory->category->name }}" @selected($filters['subcategory'] === $subcategory->name)>{{ $subcategory->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="field">
                <span class="field__label">Производитель</span>
                <select name="manufacturer">
                    <option value="">Все производители</option>
                    @foreach($manufacturers as $manufacturer)
                        <option value="{{ $manufacturer->name }}" @selected($filters['manufacturer'] === $manufacturer->name)>{{ $manufacturer->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="field">
                <span class="field__label">Размер</span>
                <select name="size">
                    <option value="">Любой размер</option>
                    @foreach($sizes as $size)
                        <option value="{{ size_label($size->value) }}" @selected($filters['size'] === size_label($size->value))>{{ size_label($size->value) }}</option>
                    @endforeach
                </select>
            </label>

            <label class="field">
                <span class="field__label">Наличие</span>
                <select name="stock">
                    @foreach($stockOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['stock'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <button class="btn btn-primary filters__submit" type="submit">Показать модели</button>
            <p class="filters__hint">Цены указаны в рублях. Товары с остатком до трёх пар подсвечены красным.</p>
        </aside>

        <section class="catalog-results" aria-label="Результаты каталога">
            <div class="catalog-toolbar">
                <p class="catalog-toolbar__count">
                    Найдено <strong>{{ $products->count() }}</strong> {{ plural_ru($products->count(), 'модель', 'модели', 'моделей') }}
                </p>
                <label class="sort-field">
                    <span>Сортировка</span>
                    <select name="sort" data-auto-submit>
                        @foreach($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <noscript><button class="btn btn-outline btn-sm" type="submit">Применить</button></noscript>
            </div>

            @if($products->isEmpty())
                <div class="empty-state">
                    <span class="empty-state__icon" aria-hidden="true">⌕</span>
                    <h2>Ничего не нашлось</h2>
                    <p>Попробуйте изменить фильтры или сбросить их — в каталоге {{ \App\Models\Product::count() }} {{ plural_ru(\App\Models\Product::count(), 'модель', 'модели', 'моделей') }}.</p>
                    <a class="btn btn-primary" href="{{ route('catalog.index') }}">Сбросить фильтры</a>
                </div>
            @else
                <div class="product-grid product-grid--catalog">
                    @foreach($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            @endif
        </section>
    </form>
@endsection
