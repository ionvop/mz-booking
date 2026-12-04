<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'Pending';
    case Confirmed = 'Confirmed';
    case Blocked = 'Blocked';
    case Cancelled = 'Cancelled';

    /**
     * Get the human-readable label for the booking status.
     */
    public function label(): string
    {
        return $this->value;
    }
}
