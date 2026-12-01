@extends('layouts.app')

@section('title', 'Восстановление пароля')
@section('body_class', 'auth-page')

@section('content')
    <div class="container auth-shell auth-shell--narrow">
        <section class="auth-card">
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="{{ route('login') }}">Вход</a>
                <span aria-hidden="true">/</span>
                <span>Восстановление</span>
            </nav>
            <h1>Восстановление пароля</h1>
            <p class="muted">Укажите логин, телефон или электронную почту, указанные в вашей учётной записи.</p>

            @if($errors->any())
                <div class="alert alert--error" role="alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="post" action="{{ route('password.email') }}" class="auth-form">
                @csrf
                <label class="field">
                    <span class="field__label">Логин, телефон или почта</span>
                    <input type="text" name="identifier" value="{{ old('identifier') }}" required autofocus autocomplete="username">
                </label>
                <button class="btn btn-primary btn-lg btn-block" type="submit">Получить код</button>
            </form>

            <p class="auth-note">В учебном проекте код восстановления выводится на экран — письма не отправляются.</p>
            <a class="link-arrow" href="{{ route('login') }}"><span aria-hidden="true">←</span> Вернуться ко входу</a>
        </section>
    </div>
@endsection
