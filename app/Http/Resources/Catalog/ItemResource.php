<?php

namespace App\Http\Resources\Catalog;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Whitelists Item fields sent to Inertia pages, exposing a public URL instead of raw photo_path.
 *
 * @mixin Item
 */
class ItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category_name' => $this->category?->name,
            'name' => $this->name,
            'description' => $this->description,
            'price_per_day' => $this->price_per_day,
            'total_stock' => $this->total_stock,
            'photo_url' => $this->photo_path !== null
                ? Storage::disk('public')->url($this->photo_path)
                : null,
            'is_active' => $this->is_active,
        ];
    }
}
