@extends('layouts.app')

@section('title', 'Доступ запрещён')

@section('content')
    <div class="container">
        <div class="error-state">
            <span class="error-state__code">403</span>
            <h1>Недостаточно прав</h1>
            <p>{{ $exception->getMessage() ?: 'У вашей учётной записи нет доступа к этому разделу.' }}</p>
            <div class="error-state__actions">
                <a class="btn btn-primary" href="{{ route('home') }}">На главную</a>
                <a class="btn btn-outline" href="{{ route('catalog.index') }}">В каталог</a>
            </div>
        </div>
    </div>
@endsection
