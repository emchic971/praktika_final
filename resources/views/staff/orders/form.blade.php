@extends('layouts.app')

@section('title', $order ? 'Редактирование заказа №'.$order->id : 'Новый заказ')

@section('content')
    @php
        $initialItems = old('items');
        if ($initialItems === null) {
            $initialItems = $order
                ? $order->items->map(fn ($item) => [
                    'item_id' => $item->id,
                    'stock_item_id' => $item->stock_item_id,
                    'quantity' => $item->quantity,
                ])->values()->all()
                : [];
        }
        $dateValue = old('order_date', $order ? $order->order_date->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i'));
    @endphp

    <div class="container page-head">
        <div>
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="{{ route('home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('staff.orders.index') }}">Заказы</a>
                <span aria-hidden="true">/</span>
                <span>{{ $order ? 'Заказ №'.$order->id : 'Новый заказ' }}</span>
            </nav>
            <h1>{{ $order ? 'Редактирование заказа №'.$order->id : 'Новый заказ' }}</h1>
            <p class="page-lead">
                {{ $order ? 'Изменения пересчитают сумму и скорректируют остатки на складе.' : 'Выберите клиента, товарные позиции и количество. Остатки спишутся автоматически.' }}
            </p>
        </div>
        <div class="page-head__aside">
            <a class="btn btn-ghost" href="{{ $order ? route('orders.show', $order) : route('staff.orders.index') }}">Отмена</a>
        </div>
    </div>

    <div class="container">
        @if($errors->any())
            <div class="alert alert--error" role="alert">
                <strong>Проверьте заполнение формы.</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post"
              action="{{ $order ? route('staff.orders.update', $order) : route('staff.orders.store') }}"
              class="order-form"
              data-order-form
              data-products-url="{{ route('staff.products.index') }}"
              data-initial="{{ json_encode($initialItems, JSON_UNESCAPED_UNICODE) }}">
            @csrf
            @if($order)
                @method('PUT')
            @endif

            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>Клиент и параметры заказа</h2>
                        <p class="muted">Можно выбрать зарегистрированного клиента или заполнить ФИО вручную.</p>
                    </div>
                </div>

                <label class="field">
                    <span class="field__label">Зарегистрированный клиент</span>
                    <select name="user_id" data-customer-select>
                        <option value="">Без привязки к учётной записи</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}"
                                    data-last="{{ $user->last_name }}"
                                    data-first="{{ $user->first_name }}"
                                    data-middle="{{ $user->middle_name }}"
                                    @selected((string) old('user_id', $order?->user_id) === (string) $user->id)>
                                {{ $user->full_name }} · {{ $user->login }} ({{ $user->roleLabel() }})
                            </option>
                        @endforeach
                    </select>
                </label>

                <div class="form-grid form-grid--3">
                    <label class="field">
                        <span class="field__label">Фамилия клиента <span class="required">*</span></span>
                        <input type="text" name="customer_last_name" value="{{ old('customer_last_name', $order?->customer_last_name) }}" required data-customer-last>
                        @error('customer_last_name')<span class="field__error">{{ $message }}</span>@enderror
                    </label>
                    <label class="field">
                        <span class="field__label">Имя клиента <span class="required">*</span></span>
                        <input type="text" name="customer_first_name" value="{{ old('customer_first_name', $order?->customer_first_name) }}" required data-customer-first>
                        @error('customer_first_name')<span class="field__error">{{ $message }}</span>@enderror
                    </label>
                    <label class="field">
                        <span class="field__label">Отчество клиента</span>
                        <input type="text" name="customer_middle_name" value="{{ old('customer_middle_name', $order?->customer_middle_name) }}" data-customer-middle>
                        @error('customer_middle_name')<span class="field__error">{{ $message }}</span>@enderror
                    </label>
                    <label class="field">
                        <span class="field__label">Дата заказа <span class="required">*</span></span>
                        <input type="datetime-local" name="order_date" value="{{ $dateValue }}" required>
                        @error('order_date')<span class="field__error">{{ $message }}</span>@enderror
                    </label>
                    <label class="field">
                        <span class="field__label">Статус <span class="required">*</span></span>
                        <select name="status" required>
                            @foreach($statuses as $status)
                                <option value="{{ $status }}" @selected(old('status', $order?->status ?? \App\Models\Order::STATUS_NEW) === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        @error('status')<span class="field__error">{{ $message }}</span>@enderror
                    </label>
                </div>
            </section>

            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>Товарные позиции</h2>
                        <p class="muted">Для каждой позиции выберите модель, размер и количество. Доступное количество указано рядом с размером.</p>
                    </div>
                    <button class="btn btn-outline btn-sm" type="button" data-add-order-item>+ Добавить позицию</button>
                </div>

                @error('items')<div class="alert alert--error">{{ $message }}</div>@enderror

                <div class="order-items-editor" data-order-items>
                    <noscript>
                        <div class="alert alert--error">Для оформления заказа включите JavaScript в браузере.</div>
                    </noscript>
                </div>

                <div class="order-total-row">
                    <span>Итого по заказу</span>
                    <strong data-order-total>{{ money(0) }}</strong>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary btn-lg" type="submit">{{ $order ? 'Сохранить изменения' : 'Создать заказ' }}</button>
                    <a class="btn btn-ghost" href="{{ $order ? route('orders.show', $order) : route('staff.orders.index') }}">Отмена</a>
                </div>
            </section>
        </form>
    </div>
@endsection
