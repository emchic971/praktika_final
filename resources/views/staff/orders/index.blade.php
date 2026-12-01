@extends('layouts.app')

@section('title', 'Управление заказами')

@section('content')
    <div class="container page-head">
        <div>
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="{{ route('home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <span>Заказы</span>
            </nav>
            <h1>Управление заказами</h1>
            <p class="page-lead">Просматривайте заказы, состав и статусы. {{ auth()->user()->isAdmin() ? 'Администратор может редактировать и удалять заказы.' : 'Менеджер может создавать и удалять заказы.' }}</p>
        </div>
        <div class="page-head__aside">
            <a class="btn btn-primary" href="{{ route('staff.orders.create') }}">+ Новый заказ</a>
        </div>
    </div>

    <div class="container">
        <div class="stat-grid">
            <a class="stat-card {{ $filters['status'] === '' ? 'is-active' : '' }}" href="{{ route('staff.orders.index', array_filter(['q' => $filters['q'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']])) }}">
                <span class="stat-card__value">{{ $totalCount }}</span>
                <span class="stat-card__label">Всего заказов</span>
            </a>
            @foreach($statuses as $status)
                <a class="stat-card {{ $filters['status'] === $status ? 'is-active' : '' }}" href="{{ route('staff.orders.index', array_filter(['q' => $filters['q'], 'status' => $status, 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']])) }}">
                    <span class="stat-card__value">{{ $statusCounts[$status] ?? 0 }}</span>
                    <span class="stat-card__label">{{ $status }}</span>
                </a>
            @endforeach
        </div>

        <form class="table-toolbar" method="get" action="{{ route('staff.orders.index') }}">
            <label class="field field--inline">
                <span class="sr-only">Поиск по номеру или клиенту</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Номер заказа или ФИО клиента" autocomplete="off">
            </label>
            <label class="field field--inline">
                <span class="sr-only">Статус</span>
                <select name="status">
                    <option value="">Все статусы</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field field--inline">
                <span class="field__label-inline">с</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}">
            </label>
            <label class="field field--inline">
                <span class="field__label-inline">по</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}">
            </label>
            <button class="btn btn-primary btn-sm" type="submit">Найти</button>
            @if(array_filter($filters))
                <a class="btn btn-ghost btn-sm" href="{{ route('staff.orders.index') }}">Сбросить</a>
            @endif
        </form>

        @if($orders->isEmpty())
            <div class="empty-state">
                <span class="empty-state__icon" aria-hidden="true">№</span>
                <h2>Заказы не найдены</h2>
                <p>Измените условия поиска или создайте новый заказ.</p>
                <a class="btn btn-primary" href="{{ route('staff.orders.create') }}">Создать заказ</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table data-table--orders">
                    <thead>
                    <tr>
                        <th>№</th>
                        <th>Дата</th>
                        <th>Клиент</th>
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
                            <td>
                                {{ $order->order_date->format('d.m.Y') }}
                                <small class="table-sub">{{ $order->order_date->format('H:i') }}</small>
                            </td>
                            <td>
                                {{ $order->customer_name }}
                                @if($order->user)
                                    <small class="table-sub">{{ $order->user->login }}</small>
                                @endif
                            </td>
                            <td>{{ $order->items_quantity ?? 0 }} шт. <small class="table-sub">{{ $order->items_count }} поз.</small></td>
                            <td>{{ money($order->total) }}</td>
                            <td><span class="status-badge {{ $order->statusClass() }}">{{ $order->status }}</span></td>
                            <td class="table-actions">
                                <a class="btn btn-ghost btn-sm" href="{{ route('orders.show', $order) }}">Открыть</a>
                                @if(auth()->user()->isAdmin())
                                    <a class="btn btn-outline btn-sm" href="{{ route('staff.orders.edit', $order) }}">Изменить</a>
                                @endif
                                <form method="post" action="{{ route('staff.orders.destroy', $order) }}" data-confirm="Удалить заказ №{{ $order->id }}? Товары будут возвращены на склад.">
                                    @csrf
                                    <button class="btn btn-danger btn-sm" type="submit">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
