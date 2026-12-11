<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Payment;
use App\Models\User;

/**
 * Authorization policy for Payment records and transfer proof access (FR-09, NFR-06, NFR-11).
 */
class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return $user->role === Role::Admin
            || $payment->user_id === $user->id
            || $payment->order?->user_id === $user->id;
    }
}
