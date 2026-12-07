import { Link } from '@inertiajs/react';

import { index as bookingsIndex } from '@/routes/bookings';
import { formatTime } from '@/lib/booking';
import type { BookingStatus, Slot, Sport } from '@/types';
import EmptyState from '@/components/ui/EmptyState';
import StatusBadge from '@/components/ui/StatusBadge';

export type RecentBooking = {
    id: number;
    sport: Sport;
    booking_date: string;
    status: BookingStatus;
    amount: number;
    slots: Slot[];
};

type RecentBookingsProps = {
    bookings: RecentBooking[];
};

function formatBookingDate(value: string): string {
    const date = new Date(`${value}T00:00:00`);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('en-PH', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

export default function RecentBookings({ bookings }: RecentBookingsProps) {
    return (
        <section className="rounded-card bg-card p-5 shadow-sm sm:p-6">
            <div className="mb-4 flex items-center justify-between gap-3">
                <div>
                    <p className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                        Activity
                    </p>
                    <h2 className="mt-1 font-display text-lg font-semibold text-ink">
                        Recent bookings
                    </h2>
                </div>
                <Link
                    href={bookingsIndex()}
                    className="shrink-0 text-sm font-semibold text-primary hover:text-dark"
                >
                    View all <span aria-hidden="true">→</span>
                </Link>
            </div>

            {bookings.length === 0 ? (
                <EmptyState
                    className="p-6 shadow-none"
                    title="No court reservations yet"
                    description="Book a court to see your reservations here."
                />
            ) : (
                <ul className="divide-y divide-line">
                    {bookings.slice(0, 3).map((booking) => {
                        const courts = [
                            ...new Set(booking.slots.map((slot) => slot.court)),
                        ].join(', ');
                        const times = booking.slots
                            .map((slot) => formatTime(slot.time))
                            .join(', ');

                        return (
                            <li
                                key={booking.id}
                                className="grid grid-cols-[48px_minmax(0,1fr)] items-center gap-x-3 gap-y-2 py-4 first:pt-1 last:pb-1 sm:grid-cols-[48px_minmax(0,1fr)_auto]"
                            >
                                <span
                                    aria-hidden="true"
                                    className="grid size-12 place-items-center rounded-md bg-tint-2 font-display text-xl text-success"
                                >
                                    {booking.sport === 'Badminton' ? '🏸' : '◉'}
                                </span>
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-semibold text-ink">
                                        {booking.sport}
                                        {courts ? ` · ${courts}` : ''}
                                    </p>
                                    <p className="mt-1 text-xs text-muted">
                                        {formatBookingDate(
                                            booking.booking_date,
                                        )}
                                        {times ? ` · ${times}` : ''}
                                    </p>
                                </div>
                                <StatusBadge
                                    status={booking.status}
                                    className="col-start-2 row-start-2 sm:col-start-3 sm:row-start-1"
                                />
                            </li>
                        );
                    })}
                </ul>
            )}
        </section>
    );
}
