import { Head } from '@inertiajs/react';

import type { Booking, User } from '@/types';

type ProfileStatistics = {
    total_bookings: number;
    confirmed_bookings: number;
    total_spend: number;
};

type Props = {
    user: User;
    statistics: ProfileStatistics;
    recent_bookings: Booking[];
};

export default function Show({ user, statistics, recent_bookings }: Props) {
    return (
        <>
            <Head title="Profile" />
            <main className="min-h-screen bg-page px-4 py-12">
                <div className="mx-auto w-full max-w-content space-y-6">
                    <div className="rounded-card bg-card p-8 shadow-sm">
                        <h1 className="font-display text-2xl font-semibold text-ink">
                            My profile
                        </h1>
                        <p className="mt-2 text-sm text-muted">
                            {user.full_name ?? user.username} · {user.role}
                        </p>
                    </div>

                    <div className="rounded-card bg-card p-8 shadow-sm">
                        <h2 className="font-display text-lg font-semibold text-ink">
                            Booking statistics
                        </h2>
                        <dl className="mt-4 grid gap-4 sm:grid-cols-3">
                            <div>
                                <dt className="text-sm text-muted">
                                    Total bookings
                                </dt>
                                <dd className="text-xl font-semibold text-ink">
                                    {statistics.total_bookings}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-muted">
                                    Confirmed
                                </dt>
                                <dd className="text-xl font-semibold text-ink">
                                    {statistics.confirmed_bookings}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-muted">
                                    Total spend
                                </dt>
                                <dd className="text-xl font-semibold text-ink">
                                    ₱{statistics.total_spend.toLocaleString()}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div className="rounded-card bg-card p-8 shadow-sm">
                        <h2 className="font-display text-lg font-semibold text-ink">
                            Recent bookings
                        </h2>
                        {recent_bookings.length === 0 ? (
                            <p className="mt-4 text-sm text-muted">
                                No court reservations yet.
                            </p>
                        ) : (
                            <ul className="mt-4 space-y-3">
                                {recent_bookings.map((booking) => (
                                    <li
                                        key={booking.id}
                                        className="flex items-center justify-between border-b border-line pb-3 text-sm text-ink last:border-0 last:pb-0"
                                    >
                                        <span>
                                            {booking.sport} ·{' '}
                                            {booking.booking_date}
                                        </span>
                                        <span className="text-muted">
                                            {booking.status}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </div>
            </main>
        </>
    );
}
