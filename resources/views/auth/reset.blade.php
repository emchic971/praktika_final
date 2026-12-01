@extends('layouts.app')

@section('title', 'Новый пароль')
@section('body_class', 'auth-page')

@section('content')
    <div class="container auth-shell auth-shell--narrow">
        <section class="auth-card">
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="{{ route('login') }}">Вход</a>
                <span aria-hidden="true">/</span>
                <span>Новый пароль</span>
            </nav>
            <h1>Новый пароль</h1>
            <p class="muted">Введите код из шести цифр и придумайте новый пароль.</p>

            @if(session('recovery_code'))
                <div class="alert alert--info" role="status">
                    <strong>Код восстановления: <span class="code-highlight">{{ session('recovery_code') }}</span></strong>
                    <p>Код действует 15 минут. В учебном проекте он показывается здесь вместо письма.</p>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert--error" role="alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="post" action="{{ route('password.update') }}" class="auth-form">
                @csrf
                <label class="field">
                    <span class="field__label">Логин</span>
                    <input type="text" name="login" value="{{ old('login', $login ?: session('recovery_login')) }}" required autocomplete="username">
                </label>
                <label class="field">
                    <span class="field__label">Код из письма</span>
                    <input type="text" name="code" value="{{ old('code') }}" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000">
                </label>
                <label class="field">
                    <span class="field__label">Новый пароль</span>
                    <input type="password" name="password" required minlength="6" autocomplete="new-password">
                </label>
                <label class="field">
                    <span class="field__label">Повторите пароль</span>
                    <input type="password" name="password_confirmation" required minlength="6" autocomplete="new-password">
                </label>
                <button class="btn btn-primary btn-lg btn-block" type="submit">Сохранить новый пароль</button>
            </form>

            <a class="link-arrow" href="{{ route('password.request') }}"><span aria-hidden="true">←</span> Запросить код ещё раз</a>
        </section>
    </div>
@endsection
