<?php

namespace App\Http\Resources\Order;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Whitelists order item snapshot attributes for Inertia responses (FR-07, FR-10, NFR-10).
 *
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'item_name' => $this->item_name,
            'qty' => (int) $this->qty,
            'unit_price' => (int) $this->unit_price,
            'rental_days' => (int) $this->rental_days,
            'subtotal' => (int) $this->subtotal,
        ];
    }
}
