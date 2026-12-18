<?php

use App\Http\Controllers\Document\DocumentController;
use Illuminate\Support\Facades\Route;

// Authorized PDF document download routes (FR-17, FR-18, NFR-11, ADR-002).
Route::middleware(['auth'])->group(function () {
    Route::get('/invoices/{invoice}/download', [DocumentController::class, 'downloadInvoice'])
        ->name('invoices.download');

    Route::get('/delivery-notes/{deliveryNote}/download', [DocumentController::class, 'downloadDeliveryNote'])
        ->name('delivery-notes.download');
});
