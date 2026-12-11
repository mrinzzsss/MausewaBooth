<?php

use App\Http\Controllers\Catalog\CategoryController;
use Illuminate\Support\Facades\Route;

// Module route pattern (SETUP-10, ADR-002): catalog routes live here, not in routes/web.php.

// Public catalog routes (no authentication middleware required — FR-02, FR-05).
Route::inertia('katalog', 'catalog/index')->name('catalog.index');

// Admin/Owner catalog management routes (FR-04, SETUP-10).
Route::middleware(['auth', 'can:access-admin'])
    ->prefix('admin/categories')
    ->name('catalog.categories.')
    ->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::post('/', [CategoryController::class, 'store'])->name('store');
        Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
    });
