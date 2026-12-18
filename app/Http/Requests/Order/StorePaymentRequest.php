<?php

namespace App\Http\Requests\Order;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validates transfer proof uploads for an existing tenant order (FR-09, BR-01, NFR-06).
 */
class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        if (! $order instanceof Order) {
            return false;
        }

        return $this->user()?->can('uploadPayment', $order) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'sender_name' => ['required', 'string', 'max:100'],
            'sender_bank' => ['required', 'string', 'max:50'],
            'transferred_at' => ['required', 'date_format:Y-m-d'],
            'proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $order = $this->route('order');

                if (! $order instanceof Order) {
                    return;
                }

                if ($this->filled('amount') && (int) $this->input('amount') !== (int) $order->total_price) {
                    $validator->errors()->add('amount', __('order.validation.amount_mismatch'));
                }

                if ($order->payment()->exists()) {
                    $validator->errors()->add('proof', __('order.validation.payment_already_exists'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => __('order.validation.amount_required'),
            'sender_name.required' => __('order.validation.sender_name_required'),
            'sender_bank.required' => __('order.validation.sender_bank_required'),
            'transferred_at.required' => __('order.validation.transferred_at_required'),
            'proof.required' => __('order.validation.proof_required'),
            'proof.image' => __('order.validation.proof_image'),
            'proof.mimes' => __('order.validation.proof_image'),
            'proof.max' => __('order.validation.proof_max'),
        ];
    }
}
