<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PosSale;
use App\Models\User;

class PosSalePolicy
{
    /**
     * Determine whether the user can create a sale.
     */
    public function create(User $user): bool
    {
        return $this->isStaff($user);
    }

    /**
     * Determine whether the user can view any sales.
     */
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    /**
     * Determine whether the user can reverse the given sale.
     */
    public function reverse(User $user, PosSale $sale): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * Determine whether the user has staff or admin privileges.
     */
    private function isStaff(User $user): bool
    {
        return in_array($user->role, [UserRole::Staff, UserRole::Admin], true);
    }
}
