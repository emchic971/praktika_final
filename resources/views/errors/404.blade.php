@extends('layouts.app')

@section('title', 'Страница не найдена')

@section('content')
    <div class="container">
        <div class="error-state">
            <span class="error-state__code">404</span>
            <h1>Страница не найдена</h1>
            <p>Возможно, ссылка устарела или товар больше не представлен в каталоге.</p>
            <div class="error-state__actions">
                <a class="btn btn-primary" href="{{ route('catalog.index') }}">В каталог</a>
                <a class="btn btn-outline" href="{{ route('home') }}">На главную</a>
            </div>
        </div>
    </div>
@endsection
