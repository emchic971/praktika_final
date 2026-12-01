@extends('layouts.app')

@section('title', 'Личный кабинет')

@section('content')
    <div class="container page-head">
        <div>
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="{{ route('home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <span>Личный кабинет</span>
            </nav>
            <h1>Личный кабинет</h1>
            <p class="page-lead">Здесь можно изменить свои данные, пароль и посмотреть историю заказов.</p>
        </div>
        <div class="page-head__aside">
            <span class="pill">{{ $user->roleLabel() }}</span>
        </div>
    </div>

    <div class="container profile-layout">
        <div class="profile-main">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>Личные данные</h2>
                        <p class="muted">Телефон и почта используются для связи по заказу и входа в систему.</p>
                    </div>
                </div>

                <form method="post" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="form-grid form-grid--3">
                        <label class="field">
                            <span class="field__label">Фамилия <span class="required">*</span></span>
                            <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" required autocomplete="family-name">
                            @error('last_name')<span class="field__error">{{ $message }}</span>@enderror
                        </label>
                        <label class="field">
                            <span class="field__label">Имя <span class="required">*</span></span>
                            <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" required autocomplete="given-name">
                            @error('first_name')<span class="field__error">{{ $message }}</span>@enderror
                        </label>
                        <label class="field">
                            <span class="field__label">Отчество</span>
                            <input type="text" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}" autocomplete="additional-name">
                            @error('middle_name')<span class="field__error">{{ $message }}</span>@enderror
                        </label>
                        <label class="field">
                            <span class="field__label">Логин</span>
                            <input type="text" value="{{ $user->login }}" disabled>
                            <span class="field__hint">Логин изменяется только администратором.</span>
                        </label>
                        <label class="field">
                            <span class="field__label">Электронная почта <span class="required">*</span></span>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email">
                            @error('email')<span class="field__error">{{ $message }}</span>@enderror
                        </label>
                        <label class="field">
                            <span class="field__label">Телефон <span class="required">*</span></span>
                            <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" required autocomplete="tel">
                            @error('phone')<span class="field__error">{{ $message }}</span>@enderror
                        </label>
                    </div>
                    <button class="btn btn-primary" type="submit">Сохранить изменения</button>
                </form>
            </section>

            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>Смена пароля</h2>
                        <p class="muted">Пароль должен содержать не менее 6 символов.</p>
                    </div>
                </div>

                <form method="post" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PUT')
                    <div class="form-grid form-grid--3">
                        <label class="field">
                            <span class="field__label">Текущий пароль <span class="required">*</span></span>
                            <input type="password" name="current_password" required autocomplete="current-password">
                            @error('current_password')<span class="field__error">{{ $message }}</span>@enderror
                        </label>
                        <label class="field">
                            <span class="field__label">Новый пароль <span class="required">*</span></span>
                            <input type="password" name="password" required autocomplete="new-password">
                            @error('password')<span class="field__error">{{ $message }}</span>@enderror
                        </label>
                        <label class="field">
                            <span class="field__label">Повторите пароль <span class="required">*</span></span>
                            <input type="password" name="password_confirmation" required autocomplete="new-password">
                        </label>
                    </div>
                    <button class="btn btn-outline" type="submit">Изменить пароль</button>
                </form>
            </section>

            <section class="card" id="orders">
                <div class="card-head">
                    <div>
                        <h2>История заказов</h2>
                        <p class="muted">Все заказы, оформленные под вашей учётной записью.</p>
                    </div>
                    <a class="link-arrow" href="{{ route('catalog.index') }}">В каталог <span aria-hidden="true">→</span></a>
                </div>

                @if($orders->isEmpty())
                    <div class="empty-state empty-state--compact">
                        <h3>Заказов пока нет</h3>
                        <p>Выберите первую пару в каталоге — заказ появится здесь.</p>
                        <a class="btn btn-primary btn-sm" href="{{ route('catalog.index') }}">Перейти в каталог</a>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                            <tr>
                                <th>№</th>
                                <th>Дата</th>
                                <th>Позиции</th>
                                <th>Сумма</th>
                                <th>Статус</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($orders as $order)
                                <tr>
                                    <td><strong>№{{ $order->id }}</strong></td>
                                    <td>{{ $order->order_date->format('d.m.Y') }}</td>
                                    <td>{{ $order->items_count }} {{ plural_ru($order->items_count, 'позиция', 'позиции', 'позиций') }}</td>
                                    <td>{{ money($order->total) }}</td>
                                    <td><span class="status-badge {{ $order->statusClass() }}">{{ $order->status }}</span></td>
                                    <td class="table-actions"><a class="btn btn-ghost btn-sm" href="{{ route('orders.show', $order) }}">Подробнее</a></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="profile-aside">
            <section class="card account-card">
                <span class="avatar avatar--lg">{{ initials($user->last_name, $user->first_name) }}</span>
                <h2>{{ $user->full_name }}</h2>
                <p class="account-card__role">{{ $user->roleLabel() }}</p>
                <dl class="account-list">
                    <div>
                        <dt>Логин</dt>
                        <dd>{{ $user->login }}</dd>
                    </div>
                    <div>
                        <dt>Телефон</dt>
                        <dd>{{ $user->phone }}</dd>
                    </div>
                    <div>
                        <dt>Почта</dt>
                        <dd>{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt>Дата регистрации</dt>
                        <dd>{{ $user->created_at->format('d.m.Y') }}</dd>
                    </div>
                </dl>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-ghost btn-block" type="submit">Выйти из аккаунта</button>
                </form>
            </section>
        </aside>
    </div>
@endsection
