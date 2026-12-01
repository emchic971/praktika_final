@extends('layouts.app')

@section('title', 'Страница устарела')

@section('content')
    <div class="container">
        <div class="error-state">
            <span class="error-state__code">419</span>
            <h1>Страница устарела</h1>
            <p>Сессия истекла. Обновите страницу и попробуйте снова.</p>
            <div class="error-state__actions">
                <a class="btn btn-primary" href="{{ url()->previous() }}">Вернуться назад</a>
                <a class="btn btn-outline" href="{{ route('home') }}">На главную</a>
            </div>
        </div>
    </div>
@endsection
