<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates Admin/Owner order rejection input (FR-15, BR-07).
 */
class RejectOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.required' => __('admin.orders.validation.rejection_reason_required'),
            'rejection_reason.max' => __('admin.orders.validation.rejection_reason_max'),
        ];
    }
}
