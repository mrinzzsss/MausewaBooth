<?php

use App\Http\Controllers\Catalog\CategoryController;
use App\Http\Controllers\Catalog\ItemController;
use App\Http\Controllers\Catalog\PublicCatalogController;
use Illuminate\Support\Facades\Route;

// Module route pattern (SETUP-10, ADR-002): catalog routes live here, not in routes/web.php.

// Public catalog routes (no authentication middleware required — FR-02, FR-05).
Route::get('katalog', [PublicCatalogController::class, 'index'])->name('catalog.index');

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

Route::middleware(['auth', 'can:access-admin'])
    ->prefix('admin/items')
    ->name('catalog.items.')
    ->group(function () {
        Route::get('/', [ItemController::class, 'index'])->name('index');
        Route::post('/', [ItemController::class, 'store'])->name('store');
        Route::put('/{item}', [ItemController::class, 'update'])->name('update');
        Route::patch('/{item}/toggle-active', [ItemController::class, 'toggleActive'])->name('toggle-active');
    });
