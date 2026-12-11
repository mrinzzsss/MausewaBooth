<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\User;

/**
 * Authorization policy for Order actions (FR-07, FR-09, FR-10, NFR-11).
 * Centralizes tenant ownership and admin access checks.
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === Role::Tenant;
    }

    public function view(User $user, Order $order): bool
    {
        return $user->role === Role::Admin || $order->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role === Role::Tenant;
    }

    public function uploadPayment(User $user, Order $order): bool
    {
        return $user->role === Role::Tenant
            && $order->user_id === $user->id
            && $order->status === OrderStatus::PendingConfirmation;
    }
}
