<?php

use Illuminate\Support\Facades\Route;

// Admin/Owner routes protected by auth and the access-admin Gate (FR-02).
Route::middleware(['auth', 'can:access-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::inertia('dashboard', 'admin/dashboard')->name('dashboard');
    });
