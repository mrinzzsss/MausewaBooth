<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\DeliveryNote;
use App\Models\User;

/**
 * Authorization policy for DeliveryNote downloads (FR-18, BR-08).
 * Only Admin/Owner may download or print delivery notes.
 */
class DeliveryNotePolicy
{
    public function view(User $user, DeliveryNote $deliveryNote): bool
    {
        return $user->role === Role::Admin;
    }
}
