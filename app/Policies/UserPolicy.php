<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can change the target user's role.
     */
    public function changeRole(User $actor, User $target, UserRole $newRole): bool
    {
        if ($actor->role !== UserRole::Admin) {
            return false;
        }

        if ($target->role !== UserRole::Admin || $newRole === UserRole::Admin) {
            return true;
        }

        return User::query()->where('role', UserRole::Admin->value)->count() > 1;
    }

    /**
     * Determine whether the user can view the target user's avatar.
     */
    public function viewAvatar(User $viewer, User $target): bool
    {
        return $viewer->is($target) || in_array($viewer->role, [UserRole::Staff, UserRole::Admin], true);
    }
}
