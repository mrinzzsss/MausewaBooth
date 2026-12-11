<?php

namespace App\Http\Resources\Order;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Whitelists active catalog item fields for the tenant checkout page (FR-07).
 *
 * @mixin Item
 */
class CheckoutItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category_name' => $this->category?->name,
            'price_per_day' => (int) $this->price_per_day,
            'total_stock' => (int) $this->total_stock,
        ];
    }
}
