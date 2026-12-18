<?php

namespace App\Http\Resources\Order;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;

/**
 * Whitelists Order attributes for tenant-facing Inertia pages (FR-07, FR-09, FR-10).
 * Intentionally omits internal storage paths such as payment proof_path and invoice file_path.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $invoiceDownloadUrl = null;

        if ($this->relationLoaded('invoice') && $this->invoice !== null && Route::has('invoices.download')) {
            $invoiceDownloadUrl = route('invoices.download', $this->invoice);
        }

        return [
            'id' => $this->id,
            'code' => $this->code,
            'event_name' => $this->event_name,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'setup_date' => $this->setup_date->toDateString(),
            'teardown_date' => $this->teardown_date->toDateString(),
            'location_address' => $this->location_address,
            'total_price' => (int) $this->total_price,
            'status' => $this->status->value,
            'rejection_reason' => $this->rejection_reason,
            'expires_at' => $this->expires_at->setTimezone('Asia/Jakarta')->toIso8601String(),
            'created_at' => $this->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'items' => OrderItemResource::collection($this->whenLoaded('items'))->resolve(),
            'has_payment' => $this->relationLoaded('payment') ? $this->payment !== null : false,
            'payment' => $this->relationLoaded('payment') && $this->payment !== null
                ? [
                    'id' => $this->payment->id,
                    'amount' => (int) $this->payment->amount,
                    'sender_name' => $this->payment->sender_name,
                    'sender_bank' => $this->payment->sender_bank,
                    'transferred_at' => $this->payment->transferred_at->toDateString(),
                    'status' => $this->payment->status->value,
                    'note' => $this->payment->note,
                    'proof_url' => Route::has('orders.payment.proof')
                        ? route('orders.payment.proof', $this->resource)
                        : null,
                ]
                : null,
            'invoice' => $this->relationLoaded('invoice') && $this->invoice !== null
                ? [
                    'invoice_number' => $this->invoice->invoice_number,
                    'issued_date' => $this->invoice->issued_date->toDateString(),
                    'download_url' => $invoiceDownloadUrl,
                ]
                : null,
        ];
    }
}
