<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\OrderController as StaffOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/product/{product}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/recover', [AuthController::class, 'showRecover'])->name('password.request');
    Route::post('/recover', [AuthController::class, 'recover'])->name('password.email');
    Route::get('/reset', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset', [AuthController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/orders/{order}', [ProfileController::class, 'showOrder'])->name('orders.show');
});

Route::middleware(['auth', 'role:admin,manager'])
    ->prefix('staff')
    ->name('staff.')
    ->group(function (): void {
        Route::get('/orders', [StaffOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/new', [StaffOrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [StaffOrderController::class, 'store'])->name('orders.store');
        Route::get('/products', [StaffOrderController::class, 'products'])->name('products.index');
        Route::post('/orders/{order}/delete', [StaffOrderController::class, 'destroy'])->name('orders.destroy');

        Route::middleware('role:admin')->group(function (): void {
            Route::get('/orders/{order}/edit', [StaffOrderController::class, 'edit'])->name('orders.edit');
            Route::put('/orders/{order}', [StaffOrderController::class, 'update'])->name('orders.update');
        });
    });
