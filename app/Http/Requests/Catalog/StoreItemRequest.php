<?php

namespace App\Http\Requests\Catalog;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Authorizes and validates creation of a new catalog Item (FR-04).
 */
class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Item::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists(Category::class, 'id')],
            'name' => ['required', 'string', 'max:100', Rule::unique(Item::class, 'name')],
            'description' => ['nullable', 'string'],
            'price_per_day' => ['required', 'integer', 'min:1'],
            'total_stock' => ['required', 'integer', 'min:0'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => __('catalog.validation.item_category_required'),
            'category_id.exists' => __('catalog.validation.item_category_exists'),
            'name.required' => __('catalog.validation.item_name_required'),
            'name.max' => __('catalog.validation.item_name_max'),
            'name.unique' => __('catalog.validation.item_name_unique'),
            'price_per_day.required' => __('catalog.validation.item_price_required'),
            'price_per_day.integer' => __('catalog.validation.item_price_integer'),
            'price_per_day.min' => __('catalog.validation.item_price_min'),
            'total_stock.required' => __('catalog.validation.item_stock_required'),
            'total_stock.integer' => __('catalog.validation.item_stock_integer'),
            'total_stock.min' => __('catalog.validation.item_stock_min'),
            'photo.image' => __('catalog.validation.item_photo_image'),
            'photo.mimes' => __('catalog.validation.item_photo_mimes'),
            'photo.max' => __('catalog.validation.item_photo_max'),
        ];
    }
}
