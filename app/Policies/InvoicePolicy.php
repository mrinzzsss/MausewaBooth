<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\User;

/**
 * Authorization policy for Invoice downloads (FR-17, NFR-11).
 * Only Admin/Owner or the tenant who owns the order may download the invoice.
 */
class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->role === Role::Admin) {
            return true;
        }

        return $invoice->order->user_id === $user->id;
    }
}
