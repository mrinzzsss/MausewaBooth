<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Order\OrderItemResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;

/**
 * Whitelists Order attributes for Admin/Owner validation pages (FR-13, FR-14, FR-15).
 * Never exposes raw internal storage paths (`proof_path`, `file_path`).
 *
 * @mixin Order
 */
class AdminOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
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
            'validated_at' => $this->validated_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'created_at' => $this->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'tenant' => $this->relationLoaded('user')
                ? [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'phone' => $this->user->phone,
                ]
                : null,
            'items' => $this->relationLoaded('items')
                ? OrderItemResource::collection($this->items)->resolve()
                : [],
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
                    'id' => $this->invoice->id,
                    'invoice_number' => $this->invoice->invoice_number,
                    'issued_date' => $this->invoice->issued_date->toDateString(),
                    'download_url' => Route::has('invoices.download')
                        ? route('invoices.download', $this->invoice)
                        : null,
                ]
                : null,
            'delivery_note' => $this->relationLoaded('deliveryNote') && $this->deliveryNote !== null
                ? [
                    'id' => $this->deliveryNote->id,
                    'note_number' => $this->deliveryNote->note_number,
                    'setup_date' => $this->deliveryNote->setup_date->toDateString(),
                    'teardown_date' => $this->deliveryNote->teardown_date->toDateString(),
                    'download_url' => Route::has('delivery-notes.download')
                        ? route('delivery-notes.download', $this->deliveryNote)
                        : null,
                ]
                : null,
        ];
    }
}
