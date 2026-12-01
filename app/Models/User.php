<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['last_name', 'first_name', 'middle_name', 'login', 'email', 'phone', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MANAGER = 'manager';

    public const ROLE_USER = 'user';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public static function findByIdentifier(string $identifier): ?self
    {
        $value = trim($identifier);
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return static::query()
            ->where(function ($query) use ($value, $digits): void {
                $query->whereRaw('lower(login) = lower(?)', [$value])
                    ->orWhereRaw('lower(email) = lower(?)', [$value]);

                if (strlen($digits) >= 10) {
                    $query->orWhereRaw("regexp_replace(phone, '[^0-9]', '', 'g') = ?", [$digits]);
                }
            })
            ->first();
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isManager();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Администратор',
            self::ROLE_MANAGER => 'Менеджер',
            default => 'Покупатель',
        };
    }

    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim(implode(' ', array_filter([
                $this->last_name,
                $this->first_name,
                $this->middle_name,
            ]))),
        );
    }

    protected function shortName(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $parts = [$this->last_name];

                if ($this->first_name !== '') {
                    $parts[] = mb_substr($this->first_name, 0, 1).'.';
                }

                if ($this->middle_name !== '') {
                    $parts[] = mb_substr($this->middle_name, 0, 1).'.';
                }

                return implode(' ', $parts);
            },
        );
    }
}
