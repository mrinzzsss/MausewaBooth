<?php

namespace App\Services\Document;

use App\Models\DeliveryNote;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Generates and retrieves private PDF files for invoices and delivery notes (FR-17, FR-18).
 */
class DocumentService
{
    public const DISK = 'local';

    /**
     * Render and store the invoice PDF in private storage, updating `file_path`.
     */
    public function generateInvoicePdf(Invoice $invoice): string
    {
        $invoice->loadMissing(['order.user', 'order.items']);

        $relativePath = 'private/invoices/'.$invoice->invoice_number.'.pdf';
        $content = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'order' => $invoice->order,
        ])->output();

        Storage::disk(self::DISK)->put($relativePath, $content);

        $invoice->forceFill(['file_path' => $relativePath])->save();

        return $relativePath;
    }

    /**
     * Render and store the delivery note PDF in private storage, updating `file_path`.
     */
    public function generateDeliveryNotePdf(DeliveryNote $deliveryNote): string
    {
        $deliveryNote->loadMissing(['order.user', 'order.items', 'logisticsCrew']);

        $relativePath = 'private/delivery-notes/'.$deliveryNote->note_number.'.pdf';
        $content = Pdf::loadView('pdf.delivery-note', [
            'deliveryNote' => $deliveryNote,
            'order' => $deliveryNote->order,
        ])->output();

        Storage::disk(self::DISK)->put($relativePath, $content);

        $deliveryNote->forceFill(['file_path' => $relativePath])->save();

        return $relativePath;
    }

    /**
     * Return an existing invoice PDF path, regenerating it automatically if missing (FR-17).
     */
    public function ensureInvoicePdf(Invoice $invoice): string
    {
        if (
            $invoice->file_path !== null
            && Storage::disk(self::DISK)->exists($invoice->file_path)
        ) {
            return $invoice->file_path;
        }

        return $this->generateInvoicePdf($invoice);
    }

    /**
     * Return an existing delivery note PDF path, regenerating it automatically if missing (FR-18).
     */
    public function ensureDeliveryNotePdf(DeliveryNote $deliveryNote): string
    {
        if (
            $deliveryNote->file_path !== null
            && Storage::disk(self::DISK)->exists($deliveryNote->file_path)
        ) {
            return $deliveryNote->file_path;
        }

        return $this->generateDeliveryNotePdf($deliveryNote);
    }
}
