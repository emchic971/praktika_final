<?php

use App\Models\Order;

if (! function_exists('money')) {
    /**
     * Форматирует сумму в рублях: 25 000 ₽.
     */
    function money(float|int|string|null $value): string
    {
        $number = (float) ($value ?? 0);
        $decimals = abs($number - round($number)) > 0.001 ? 2 : 0;

        return number_format($number, $decimals, ',', "\u{00A0}")."\u{00A0}₽";
    }
}

if (! function_exists('size_label')) {
    /**
     * Форматирует размер обуви: 36,5.
     */
    function size_label(float|int|string|null $value): string
    {
        $number = (float) ($value ?? 0);
        $formatted = number_format($number, 1, ',', '');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}

if (! function_exists('plural_ru')) {
    /**
     * Выбирает правильную форму существительного для русского языка.
     */
    function plural_ru(int $count, string $one, string $few, string $many): string
    {
        $abs = abs($count) % 100;
        $last = $abs % 10;

        if ($abs > 10 && $abs < 20) {
            return $many;
        }

        if ($last > 1 && $last < 5) {
            return $few;
        }

        if ($last === 1) {
            return $one;
        }

        return $many;
    }
}

if (! function_exists('order_status')) {
    /**
     * Возвращает человекочитаемый статус заказа.
     */
    function order_status(string $status): string
    {
        return in_array($status, Order::STATUSES, true) ? $status : Order::STATUS_NEW;
    }
}

if (! function_exists('initials')) {
    /**
     * Возвращает инициалы для аватара.
     */
    function initials(?string $lastName, ?string $firstName): string
    {
        $first = mb_substr(trim((string) $firstName), 0, 1);
        $last = mb_substr(trim((string) $lastName), 0, 1);

        return mb_strtoupper($first.$last);
    }
}
