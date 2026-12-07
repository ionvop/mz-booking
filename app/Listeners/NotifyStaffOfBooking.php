<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\BookingCreated;
use App\Mail\NewBookingNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotifyStaffOfBooking
{
    /**
     * Send a best-effort new-booking email to opted-in staff and admins.
     */
    public function handle(BookingCreated $event): void
    {
        $booking = $event->booking->loadMissing(['slots', 'user']);

        $member = $booking->customer_name
            ?? $booking->user->full_name
            ?? $booking->user->username
            ?? 'Member';

        $times = array_values(
            $booking->slots
                ->map(fn ($slot): string => $slot->time.' ('.$slot->court.')')
                ->all()
        );

        $notification = new NewBookingNotification(
            member: $member,
            sport: $booking->sport->value,
            date: $booking->booking_date->toDateString(),
            times: $times,
            amount: '₱'.number_format((float) $booking->amount, 2),
        );

        $recipients = User::query()
            ->whereIn('role', [UserRole::Staff->value, UserRole::Admin->value])
            ->where('notifications_enabled', true)
            ->whereNotNull('email')
            ->get()
            ->filter(fn (User $user): bool => filter_var($user->email, FILTER_VALIDATE_EMAIL) !== false);

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient->email)->send($notification);
            } catch (Throwable $exception) {
                Log::warning('Failed to send new booking notification.', [
                    'booking_id' => $booking->id,
                    'email' => $recipient->email,
                    'message' => $exception->getMessage(),
                ]);
            }
        }
    }
}
