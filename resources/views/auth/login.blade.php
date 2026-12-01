@extends('layouts.app')

@section('title', 'Вход в систему')
@section('body_class', 'auth-page')

@section('content')
    <div class="container auth-shell">
        <section class="auth-aside">
            <p class="eyebrow">Личный кабинет</p>
            <h2>Рады видеть вас снова</h2>
            <p>Войдите, чтобы оформлять заказы, хранить историю покупок и управлять своими данными.</p>

            <div class="demo-accounts">
                <h3>Демонстрационные учётные записи</h3>
                <ul>
                    <li><span>Администратор</span><code>isivanov</code></li>
                    <li><span>Менеджер</span><code>papetrov</code></li>
                    <li><span>Покупатель</span><code>asidorova</code></li>
                </ul>
                <p>Пароль для всех: <code>123456</code></p>
            </div>
        </section>

        <section class="auth-card">
            <h1>Вход в систему</h1>
            <p class="muted">Используйте логин, номер телефона или электронную почту.</p>

            @if($errors->any())
                <div class="alert alert--error" role="alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="post" action="{{ route('login.store') }}" class="auth-form">
                @csrf
                <input type="hidden" name="next" value="{{ $next }}">
                <label class="field">
                    <span class="field__label">Логин, телефон или почта</span>
                    <input type="text" name="identifier" value="{{ old('identifier') }}" required autofocus autocomplete="username" placeholder="Например, isivanov">
                </label>
                <label class="field">
                    <span class="field__label">Пароль</span>
                    <input type="password" name="password" required autocomplete="current-password" placeholder="Введите пароль">
                </label>
                <div class="auth-form__row">
                    <label class="checkbox-field checkbox-field--compact">
                        <input type="checkbox" name="remember" value="1">
                        <span>Запомнить меня</span>
                    </label>
                    <a class="link-accent" href="{{ route('password.request') }}">Забыли пароль?</a>
                </div>
                <button class="btn btn-primary btn-lg btn-block" type="submit">Войти</button>
            </form>

            <p class="auth-note">Нет учётной записи? В учебном проекте пользователи создаются администратором — обратитесь к менеджеру магазина.</p>
        </section>
    </div>
@endsection
