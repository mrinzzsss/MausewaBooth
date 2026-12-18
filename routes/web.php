<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        /** @var User $user */
        $user = Auth::user();

        return redirect()->route($user->role->homeRoute());
    }

    return redirect()->route('catalog.index');
})->name('home');

// One route file per module (ADR-002). Add module routes in their own file, not here.
require __DIR__.'/catalog.php';
require __DIR__.'/orders.php';
require __DIR__.'/documents.php';
require __DIR__.'/admin.php';
require __DIR__.'/settings.php';
