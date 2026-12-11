<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Category;
use App\Models\User;

/**
 * Policy pattern (SETUP-10): centralizes authorization checks for Category actions.
 * Controllers and requests call Gate/Policy abilities instead of checking $user->role directly.
 */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === Role::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === Role::Admin;
    }

    public function update(User $user, Category $category): bool
    {
        return $user->role === Role::Admin;
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->role === Role::Admin;
    }
}
