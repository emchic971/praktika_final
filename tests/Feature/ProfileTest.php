<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_personal_data(): void
    {
        $user = User::factory()->create([
            'email' => 'old@example.com',
            'phone' => '+7 (900) 000-00-01',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'last_name' => 'Сидорова',
                'first_name' => 'Анна',
                'middle_name' => 'Дмитриевна',
                'email' => 'new@example.com',
                'phone' => '+7 (900) 000-00-02',
            ])
            ->assertRedirect(route('profile.index'));

        $user->refresh();

        $this->assertSame('Сидорова', $user->last_name);
        $this->assertSame('new@example.com', $user->email);
        $this->assertSame('+7 (900) 000-00-02', $user->phone);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create(['email' => 'mine@example.com']);

        $this->actingAs($user)
            ->from(route('profile.index'))
            ->put(route('profile.update'), [
                'last_name' => 'Иванов',
                'first_name' => 'Иван',
                'email' => 'taken@example.com',
                'phone' => $user->phone,
            ])
            ->assertRedirect(route('profile.index'))
            ->assertSessionHasErrors('email');
    }

    public function test_user_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'old-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('profile.index'));

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_password_change_requires_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)
            ->from(route('profile.index'))
            ->put(route('profile.password'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }
}
