<?php

use App\Http\Controllers\Order\OrderController;
use App\Http\Controllers\Order\PaymentController;
use Illuminate\Support\Facades\Route;

// Module route file for tenant orders & payments (ADR-002).
Route::middleware(['auth', 'can:access-tenant'])
    ->prefix('pesanan')
    ->name('orders.')
    ->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/buat', [OrderController::class, 'create'])->name('create');
        Route::post('/', [OrderController::class, 'store'])->name('store');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        Route::get('/{order}/pembayaran', [PaymentController::class, 'create'])->name('payment.create');
        Route::post('/{order}/pembayaran', [PaymentController::class, 'store'])->name('payment.store');
    });

// Authorized private transfer proof route accessible by order owner and Admin/Owner (NFR-06, NFR-11).
Route::middleware(['auth'])
    ->get('/pesanan/{order}/bukti-transfer', [PaymentController::class, 'proof'])
    ->name('orders.payment.proof');
