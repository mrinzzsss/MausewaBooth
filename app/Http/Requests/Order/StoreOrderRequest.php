<?php

namespace App\Http\Requests\Order;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates tenant checkout payloads for order creation (FR-07).
 * Never accepts user_id, status, total_price, or role from client input.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Order::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $todayWib = CarbonImmutable::now('Asia/Jakarta')->toDateString();

        return [
            'event_name' => ['required', 'string', 'max:150'],
            'setup_date' => ['required', 'date_format:Y-m-d'],
            'start_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:setup_date',
                'after_or_equal:'.$todayWib,
            ],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'teardown_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:end_date'],
            'location_address' => ['required', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'event_name.required' => __('order.validation.event_name_required'),
            'event_name.max' => __('order.validation.event_name_max'),
            'setup_date.required' => __('order.validation.setup_date_required'),
            'start_date.required' => __('order.validation.start_date_required'),
            'start_date.after_or_equal' => __('order.validation.start_date_not_past'),
            'end_date.required' => __('order.validation.end_date_required'),
            'end_date.after_or_equal' => __('order.validation.end_date_after_or_equal_start'),
            'teardown_date.required' => __('order.validation.teardown_date_required'),
            'teardown_date.after_or_equal' => __('order.validation.teardown_date_after_or_equal_end'),
            'location_address.required' => __('order.validation.location_address_required'),
            'items.required' => __('order.validation.items_required'),
            'items.min' => __('order.validation.items_required'),
            'items.*.item_id.exists' => __('order.validation.item_not_found'),
            'items.*.qty.min' => __('order.validation.item_qty_min'),
        ];
    }
}
