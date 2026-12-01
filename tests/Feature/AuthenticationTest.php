<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_login_email_or_phone(): void
    {
        $user = User::factory()->create([
            'login' => 'client',
            'email' => 'client@example.com',
            'phone' => '+7 (900) 111-22-33',
            'password' => 'secret123',
        ]);

        foreach (['client', 'client@example.com', '+7 (900) 111-22-33'] as $identifier) {
            $response = $this->post('/login', [
                'identifier' => $identifier,
                'password' => 'secret123',
            ]);

            $response->assertRedirect(route('catalog.index'));
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }

    public function test_login_with_wrong_password_shows_an_error(): void
    {
        User::factory()->create(['login' => 'client', 'password' => 'secret123']);

        $response = $this->from('/login')->post('/login', [
            'identifier' => 'client',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_staff_is_redirected_to_orders_after_login(): void
    {
        $manager = User::factory()->manager()->create(['password' => 'secret123']);

        $this->post('/login', [
            'identifier' => $manager->login,
            'password' => 'secret123',
        ])->assertRedirect(route('staff.orders.index'));
    }

    public function test_guest_can_recover_password_with_code(): void
    {
        $user = User::factory()->create([
            'login' => 'client',
            'email' => 'client@example.com',
            'password' => 'old-password',
        ]);

        $response = $this->post('/recover', ['identifier' => 'client@example.com']);
        $response->assertRedirect(route('password.reset', ['login' => 'client']));

        $code = $response->getSession()->get('recovery_code');
        $this->assertNotNull($code);

        $this->post('/reset', [
            'login' => 'client',
            'code' => $code,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_cart_requires_authentication(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));
    }
}
