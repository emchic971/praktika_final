@extends('layouts.app')

@section('title', 'Ошибка сервера')

@section('content')
    <div class="container">
        <div class="error-state">
            <span class="error-state__code">500</span>
            <h1>Что-то пошло не так</h1>
            <p>Мы уже разбираемся. Попробуйте обновить страницу через минуту.</p>
            <div class="error-state__actions">
                <a class="btn btn-primary" href="{{ route('home') }}">На главную</a>
                <a class="btn btn-outline" href="{{ route('catalog.index') }}">В каталог</a>
            </div>
        </div>
    </div>
@endsection
