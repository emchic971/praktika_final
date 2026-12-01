@extends('layouts.app')

@section('title', 'Заказ №'.$order->id)

@section('content')
    <div class="container page-head">
        <div>
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="{{ route('home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                @if($fromStaff)
                    <a href="{{ route('staff.orders.index') }}">Заказы</a>
                @else
                    <a href="{{ route('profile.index') }}">Личный кабинет</a>
                @endif
                <span aria-hidden="true">/</span>
                <span>Заказ №{{ $order->id }}</span>
            </nav>
            <h1>Заказ №{{ $order->id }}</h1>
            <p class="page-lead">Оформлен {{ $order->order_date->format('d.m.Y') }} в {{ $order->order_date->format('H:i') }}.</p>
        </div>
        <div class="page-head__aside">
            <span class="status-badge status-badge--lg {{ $order->statusClass() }}">{{ $order->status }}</span>
        </div>
    </div>

    <div class="container">
        @if($order->status === \App\Models\Order::STATUS_CANCELLED)
            <div class="alert alert--error" role="alert">Заказ отменён. Если это ошибка — свяжитесь с менеджером.</div>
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

        <div class="order-layout">
            <section class="card order-items-card">
                <div class="card-head">
                    <div>
                        <h2>Состав заказа</h2>
                        <p class="muted">{{ $order->items->sum('quantity') }} {{ plural_ru($order->items->sum('quantity'), 'пара', 'пары', 'пар') }} в {{ $order->items->count() }} {{ plural_ru($order->items->count(), 'позиции', 'позициях', 'позициях') }}</p>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="data-table data-table--order">
                        <thead>
                        <tr>
                            <th>Товар</th>
                            <th>Размер</th>
                            <th>Кол-во</th>
                            <th>Цена</th>
                            <th>Сумма</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }}</td>
                                <td>{{ size_label($item->size_value) }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ money($item->unit_price) }}</td>
                                <td>{{ money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="4">Итого</td>
                            <td>{{ money($order->total) }}</td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <aside class="order-aside">
                <section class="card">
                    <h2>Получатель</h2>
                    <p class="order-customer">{{ $order->customer_name }}</p>
                    @if($order->user)
                        <dl class="account-list account-list--compact">
                            <div>
                                <dt>Учётная запись</dt>
                                <dd>{{ $order->user->login }}</dd>
                            </div>
                            <div>
                                <dt>Телефон</dt>
                                <dd>{{ $order->user->phone }}</dd>
                            </div>
                            <div>
                                <dt>Почта</dt>
                                <dd>{{ $order->user->email }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="muted">Заказ оформлен без привязки к учётной записи.</p>
                    @endif
                </section>

                <section class="card">
                    <h2>Статус заказа</h2>
                    <ol class="order-steps">
                        @foreach([\App\Models\Order::STATUS_NEW, \App\Models\Order::STATUS_CONFIRMED, \App\Models\Order::STATUS_PACKED, \App\Models\Order::STATUS_DONE] as $step)
                            @php
                                $currentIndex = array_search($order->status, [\App\Models\Order::STATUS_NEW, \App\Models\Order::STATUS_CONFIRMED, \App\Models\Order::STATUS_PACKED, \App\Models\Order::STATUS_DONE], true);
                                $stepIndex = $loop->index;
                                $isDone = $order->status !== \App\Models\Order::STATUS_CANCELLED && $currentIndex !== false && $stepIndex <= $currentIndex;
                            @endphp
                            <li class="{{ $isDone ? 'is-done' : '' }}">
                                <span class="order-steps__dot" aria-hidden="true"></span>
                                <span>{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                    @if($order->status === \App\Models\Order::STATUS_CANCELLED)
                        <p class="muted">Заказ отменён.</p>
                    @endif
                </section>

                @if($fromStaff)
                    <section class="card staff-order-actions">
                        <h2>Действия</h2>
                        <div class="action-stack">
                            @if(auth()->user()->isAdmin())
                                <a class="btn btn-primary btn-block" href="{{ route('staff.orders.edit', $order) }}">Редактировать заказ</a>
                            @endif
                            <form method="post" action="{{ route('staff.orders.destroy', $order) }}" data-confirm="Удалить заказ №{{ $order->id }}? Товары будут возвращены на склад.">
                                @csrf
                                <button class="btn btn-danger btn-block" type="submit">Удалить заказ</button>
                            </form>
                        </div>
                        <a class="btn btn-ghost btn-block" href="{{ route('staff.orders.index') }}">К списку заказов</a>
                    </section>
                @else
                    <a class="btn btn-outline btn-block" href="{{ route('profile.index') }}#orders">Ко всем заказам</a>
                @endif
            </aside>
        </div>
    </div>
@endsection
