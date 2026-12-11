<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Item;
use App\Models\User;

/**
 * Authorization policy for catalog Item management (FR-04).
 */
class ItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === Role::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === Role::Admin;
    }

    public function update(User $user, Item $item): bool
    {
        return $user->role === Role::Admin;
    }

    public function toggleActive(User $user, Item $item): bool
    {
        return $user->role === Role::Admin;
    }
}
