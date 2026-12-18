<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Services\Document\DocumentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves authorized PDF downloads for invoices and delivery notes (FR-17, FR-18, NFR-11).
 */
class DocumentController extends Controller
{
    public function downloadInvoice(Invoice $invoice, DocumentService $service): StreamedResponse
    {
        $invoice->loadMissing('order');
        Gate::authorize('view', $invoice);

        $path = $service->ensureInvoicePdf($invoice);

        return Storage::disk(DocumentService::DISK)->download(
            $path,
            $invoice->invoice_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function downloadDeliveryNote(DeliveryNote $deliveryNote, DocumentService $service): StreamedResponse
    {
        Gate::authorize('view', $deliveryNote);

        $path = $service->ensureDeliveryNotePdf($deliveryNote);

        return Storage::disk(DocumentService::DISK)->download(
            $path,
            $deliveryNote->note_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
