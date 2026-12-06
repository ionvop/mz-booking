<?php

namespace App\Enums;

enum AvailabilityState: string
{
    case Available = 'Available';
    case Booked = 'Booked';
    case Closed = 'Closed';

    /**
     * Get the human-readable label for the availability state.
     */
    public function label(): string
    {
        return $this->value;
    }
}
