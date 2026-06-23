<?php

use App\Http\Controllers\ProductController;
use App\Http\Controllers\Seller\ProductController as SellerProductController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboard;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use Illuminate\Support\Facades\Route;

// ─── PUBLIC ─────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/products', [ProductController::class, 'index'])
    ->name('products.index');

Route::get('/products/{product:slug}', [ProductController::class, 'show'])
    ->name('products.show');

// ─── BUYER ──────────────────────────────────────────
Route::middleware(['auth', 'role:buyer'])->group(function () {

    // Checkout
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    // Pesanan Buyer
    Route::resource('orders', OrderController::class)->only(['index', 'show']);

    // Pembayaran
    Route::get('/orders/{order}/payment', [PaymentController::class, 'show'])->name('orders.payment');
    Route::post('/orders/{order}/payment', [PaymentController::class, 'upload'])->name('orders.payment.upload');

    // ─── Cart ────────────────────────────────────────
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');
});

// ─── SELLER ─────────────────────────────────────────
Route::middleware(['auth', 'role:seller'])
    ->prefix('seller')
    ->name('seller.')
    ->group(function () {
        Route::get('/dashboard', [SellerDashboard::class, 'index'])
            ->name('dashboard');
        Route::resource('products', SellerProductController::class);

        // Pesanan Masuk
        Route::resource('orders', SellerOrderController::class)
            ->only(['index', 'show']);
        Route::post('/orders/{order}/verify', [SellerOrderController::class, 'verify'])->name('orders.verify');
        Route::post('/orders/{order}/reject', [SellerOrderController::class, 'reject'])->name('orders.reject');
        Route::post('/orders/{order}/ship', [SellerOrderController::class, 'ship'])->name('orders.ship');
    });

// ─── ADMIN ──────────────────────────────────────────
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboard::class, 'index'])
            ->name('dashboard');
        Route::resource('categories', CategoryController::class);
    });

require __DIR__.'/auth.php';
