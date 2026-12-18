<?php

use App\Http\Controllers\Order\OrderController;
use Illuminate\Support\Facades\Route;

// Module route file for tenant orders & payments (ADR-002).
Route::middleware(['auth', 'can:access-tenant'])
    ->prefix('pesanan')
    ->name('orders.')
    ->group(function () {
        Route::get('/buat', [OrderController::class, 'create'])->name('create');
        Route::post('/', [OrderController::class, 'store'])->name('store');
    });
