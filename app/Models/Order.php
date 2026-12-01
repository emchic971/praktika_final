<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'customer_last_name',
    'customer_first_name',
    'customer_middle_name',
    'order_date',
    'status',
    'total',
    'stock_applied',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public const STATUS_NEW = 'Новый';

    public const STATUS_CONFIRMED = 'Подтверждён';

    public const STATUS_PACKED = 'Собран';

    public const STATUS_DONE = 'Выполнен';

    public const STATUS_CANCELLED = 'Отменён';

    public const STATUSES = [
        self::STATUS_NEW,
        self::STATUS_CONFIRMED,
        self::STATUS_PACKED,
        self::STATUS_DONE,
        self::STATUS_CANCELLED,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_date' => 'datetime',
            'total' => 'decimal:2',
            'stock_applied' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            self::STATUS_CONFIRMED => 'status-confirmed',
            self::STATUS_PACKED => 'status-packed',
            self::STATUS_DONE => 'status-done',
            self::STATUS_CANCELLED => 'status-cancelled',
            default => 'status-new',
        };
    }

    public function itemsQuantity(): int
    {
        return (int) $this->items->sum('quantity');
    }

    protected function customerName(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim(implode(' ', array_filter([
                $this->customer_last_name,
                $this->customer_first_name,
                $this->customer_middle_name,
            ]))),
        );
    }
}
