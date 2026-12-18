<?php

use App\Http\Controllers\Admin\OrderValidationController;
use Illuminate\Support\Facades\Route;

// Admin/Owner routes protected by auth and the access-admin Gate (FR-02, FR-13..15).
Route::middleware(['auth', 'can:access-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::inertia('dashboard', 'admin/dashboard')->name('dashboard');

        Route::prefix('orders')
            ->name('orders.')
            ->group(function () {
                Route::get('/', [OrderValidationController::class, 'index'])->name('index');
                Route::get('/{order}', [OrderValidationController::class, 'show'])->name('show');
                Route::post('/{order}/approve', [OrderValidationController::class, 'approve'])->name('approve');
                Route::post('/{order}/reject', [OrderValidationController::class, 'reject'])->name('reject');
            });
    });
