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

    // Temporary until FR-05 (public catalog) is ready: guests on `/` go to `/login` (`/katalog` stays public).
    return redirect()->route('login');
})->name('home');

// One route file per module (ADR-002). Add module routes in their own file, not here.
require __DIR__.'/catalog.php';
require __DIR__.'/admin.php';
require __DIR__.'/settings.php';
