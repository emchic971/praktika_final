<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\PasswordReset;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        return view('auth.login', [
            'next' => $this->safeNextPath($request->string('next')->toString()),
        ]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $user = User::findByIdentifier($request->string('identifier')->toString());

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return back()
                ->withErrors(['identifier' => 'Неверный логин или пароль. Проверьте введённые данные.'])
                ->onlyInput('identifier', 'next');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $next = $this->safeNextPath($request->string('next')->toString());

        return redirect()
            ->to($next ?? ($user->isStaff() ? route('staff.orders.index') : route('catalog.index')))
            ->with('status', "Добро пожаловать, {$user->first_name}! Вы вошли как {$user->roleLabel()}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('catalog.index')->with('status', 'Вы вышли из системы.');
    }

    public function showRecover(): View
    {
        return view('auth.recover');
    }

    public function recover(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
        ], [
            'identifier.required' => 'Укажите логин, телефон или электронную почту.',
        ]);

        $user = User::findByIdentifier($validated['identifier']);

        if ($user === null) {
            return back()
                ->withErrors(['identifier' => 'Пользователь с такими данными не найден.'])
                ->onlyInput('identifier');
        }

        $code = (string) random_int(100000, 999999);

        PasswordReset::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => now()->addMinutes(15),
            'used' => false,
        ]);

        return redirect()
            ->route('password.reset', ['login' => $user->login])
            ->with('recovery_code', $code)
            ->with('recovery_login', $user->login);
    }

    public function showReset(Request $request): View
    {
        return view('auth.reset', [
            'login' => $request->string('login')->toString(),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:40'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'code.digits' => 'Код должен состоять из шести цифр.',
            'password.min' => 'Новый пароль должен содержать не менее 6 символов.',
            'password.confirmed' => 'Пароли не совпадают.',
        ]);

        $user = User::query()
            ->whereRaw('lower(login) = lower(?)', [$validated['login']])
            ->first();

        $reset = $user === null ? null : PasswordReset::query()
            ->where('user_id', $user->id)
            ->where('code', $validated['code'])
            ->where('used', false)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($user === null || $reset === null) {
            return back()
                ->withErrors(['code' => 'Код не найден или истёк. Запросите восстановление пароля ещё раз.'])
                ->onlyInput('login');
        }

        $user->update(['password' => $validated['password']]);
        $reset->update(['used' => true]);

        return redirect()
            ->route('login')
            ->with('status', 'Пароль изменён. Теперь вы можете войти с новым паролем.');
    }

    private function safeNextPath(string $next): ?string
    {
        if ($next === '' || ! str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return null;
        }

        return $next;
    }
}
