<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class AuditLogPolicy
{
    /**
     * Only administrators may review the audit trail.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }
}
