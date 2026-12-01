<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'last_name' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'middle_name' => fake()->middleName() ?? '',
            'login' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+7 (900) '.fake()->unique()->numerify('###-##-##'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_USER,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => ['role' => User::ROLE_ADMIN]);
    }

    public function manager(): static
    {
        return $this->state(fn (): array => ['role' => User::ROLE_MANAGER]);
    }
}
