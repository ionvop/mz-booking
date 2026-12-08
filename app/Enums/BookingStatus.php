<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'Pending';
    case Confirmed = 'Confirmed';
    case Blocked = 'Blocked';
    case Cancelled = 'Cancelled';

    /**
     * Statuses that reserve a slot exclusively (BR-04).
     *
     * Pending bookings no longer block availability: another booking may
     * take the same slot, with the overlap flagged for staff resolution.
     *
     * @return list<BookingStatus>
     */
    public static function blockingStatuses(): array
    {
        return [self::Confirmed];
    }

    /**
     * Statuses that still represent a live schedule commitment.
     *
     * @return list<BookingStatus>
     */
    public static function activeStatuses(): array
    {
        return [self::Pending, self::Confirmed];
    }

    /**
     * Get the human-readable label for the booking status.
     */
    public function label(): string
    {
        return $this->value;
    }
}
