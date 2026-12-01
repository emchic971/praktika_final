@extends('layouts.app')

@section('title', 'Оформление заказа')

@section('content')
    <div class="container page-head">
        <div>
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="{{ route('home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('cart.index') }}">Корзина</a>
                <span aria-hidden="true">/</span>
                <span>Оформление</span>
            </nav>
            <h1>Оформление заказа</h1>
            <p class="page-lead">Укажите получателя — менеджер свяжется с вами для подтверждения заказа.</p>
        </div>
    </div>

    <div class="container">
        @if($errors->any())
            <div class="alert alert--error" role="alert">
                <strong>Проверьте данные формы.</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="checkout-layout" method="post" action="{{ route('checkout.store') }}">
            @csrf
            <section class="card checkout-form">
                <h2>Данные получателя</h2>
                <p class="muted">Эти данные попадут в заказ. При необходимости укажите другого получателя.</p>

                <div class="form-grid form-grid--3">
                    <label class="field">
                        <span class="field__label">Фамилия <span class="required">*</span></span>
                        <input type="text" name="customer_last_name" value="{{ old('customer_last_name', auth()->user()->last_name) }}" required autocomplete="family-name">
                        @error('customer_last_name')<span class="field__error">{{ $message }}</span>@enderror
                    </label>
                    <label class="field">
                        <span class="field__label">Имя <span class="required">*</span></span>
                        <input type="text" name="customer_first_name" value="{{ old('customer_first_name', auth()->user()->first_name) }}" required autocomplete="given-name">
                        @error('customer_first_name')<span class="field__error">{{ $message }}</span>@enderror
                    </label>
                    <label class="field">
                        <span class="field__label">Отчество</span>
                        <input type="text" name="customer_middle_name" value="{{ old('customer_middle_name', auth()->user()->middle_name) }}" autocomplete="additional-name">
                        @error('customer_middle_name')<span class="field__error">{{ $message }}</span>@enderror
                    </label>
                </div>

                <div class="contact-grid">
                    <div>
                        <span class="contact-label">Телефон</span>
                        <strong>{{ auth()->user()->phone }}</strong>
                    </div>
                    <div>
                        <span class="contact-label">Электронная почта</span>
                        <strong>{{ auth()->user()->email }}</strong>
                    </div>
                    <div>
                        <span class="contact-label">Способ оплаты</span>
                        <strong>При получении</strong>
                    </div>
                </div>
                <p class="muted">Изменить контактные данные можно в <a href="{{ route('profile.index') }}">личном кабинете</a>.</p>

                <label class="checkbox-field">
                    <input type="checkbox" required>
                    <span>Я подтверждаю корректность данных и согласен с условиями обработки персональных данных.</span>
                </label>
            </section>

            <aside class="cart-summary checkout-summary">
                <h2>Ваш заказ</h2>
                <ul class="checkout-items">
                    @foreach($items as $item)
                        @php
                            $product = $item->stockItem->product;
                        @endphp
                        <li class="checkout-item">
                            <img src="{{ $product->image_url }}" alt="" width="56" height="48" loading="lazy">
                            <span class="checkout-item__name">
                                {{ $product->name }}
                                <small>Размер {{ size_label($item->stockItem->size->value) }} · {{ $item->quantity }} шт.</small>
                            </span>
                            <span class="checkout-item__price">{{ money((float) $product->price * $item->quantity) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="summary-list">
                    <div class="summary-list__total">
                        <dt>К оплате</dt>
                        <dd>{{ money($total) }}</dd>
                    </div>
                </dl>
                <button class="btn btn-primary btn-lg btn-block" type="submit">Подтвердить заказ</button>
                <a class="btn btn-ghost btn-block" href="{{ route('cart.index') }}">Вернуться в корзину</a>
                <p class="cart-summary__note">После оформления заказ получит статус «Новый» и появится в истории.</p>
            </aside>
        </form>
    </div>
@endsection
