<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /**
     * Determine whether the user can view any bookings.
     */
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    /**
     * Determine whether the user can view the given booking.
     */
    public function view(User $user, Booking $booking): bool
    {
        return $this->isStaff($user);
    }

    /**
     * Determine whether the user can update the given booking's status.
     */
    public function updateStatus(User $user, Booking $booking): bool
    {
        return $this->isStaff($user);
    }

    /**
     * Determine whether the user can reschedule the given booking.
     */
    public function reschedule(User $user, Booking $booking): bool
    {
        return $this->isStaff($user);
    }

    /**
     * Determine whether the user can create a walk-in booking.
     */
    public function createWalkIn(User $user): bool
    {
        return $this->isStaff($user);
    }

    /**
     * Determine whether the user can cancel the given booking.
     */
    public function cancel(User $user, Booking $booking): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($booking->user_id !== $user->id) {
            return false;
        }

        if (! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Confirmed], true)) {
            return false;
        }

        $earliestSlotTime = $booking->slots->min('time');

        if (! is_string($earliestSlotTime)) {
            return true;
        }

        return $booking->booking_date->copy()
            ->setTimeFromTimeString($earliestSlotTime)
            ->isFuture();
    }

    /**
     * Determine whether the user has staff or admin privileges.
     */
    private function isStaff(User $user): bool
    {
        return in_array($user->role, [UserRole::Staff, UserRole::Admin], true);
    }
}
