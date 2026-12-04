<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Determine whether the user can manage the product catalogue.
     */
    public function manage(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }
}
