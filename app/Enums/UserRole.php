<?php

namespace App\Enums;

enum UserRole: string
{
    case Member = 'member';
    case Staff = 'staff';
    case Admin = 'admin';

    /**
     * Get the human-readable label for the role.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }
}
