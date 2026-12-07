import { Head, setLayoutProps } from '@inertiajs/react';

import AppShell from '@/components/AppShell';
import NotificationToggle from '@/components/profile/NotificationToggle';
import EmptyState from '@/components/ui/EmptyState';
import StatCard from '@/components/ui/StatCard';
import StatusBadge from '@/components/ui/StatusBadge';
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
    setLayoutProps({ title: 'My Profile' });

    return (
        <>
            <Head title="Profile" />
            <div className="space-y-6">
                <div className="rounded-card bg-card p-8 shadow-sm">
                    <h1 className="font-display text-2xl font-semibold text-ink">
                        My profile
                    </h1>
                    <p className="mt-2 text-sm text-muted">
                        {user.full_name ?? user.username} · {user.role}
                    </p>
                </div>

                {(user.role === 'staff' || user.role === 'admin') && (
                    <div className="rounded-card bg-card p-8 shadow-sm">
                        <h2 className="font-display text-lg font-semibold text-ink">
                            Notifications
                        </h2>
                        <div className="mt-4">
                            <NotificationToggle
                                enabled={user.notifications_enabled}
                                email={user.email}
                            />
                        </div>
                    </div>
                )}

                <div className="rounded-card bg-card p-8 shadow-sm">
                    <h2 className="font-display text-lg font-semibold text-ink">
                        Booking statistics
                    </h2>
                    <div className="mt-4 grid gap-4 sm:grid-cols-3">
                        <StatCard
                            label="Total bookings"
                            value={statistics.total_bookings}
                        />
                        <StatCard
                            label="Confirmed"
                            value={statistics.confirmed_bookings}
                        />
                        <StatCard
                            label="Total spend"
                            value={`₱${statistics.total_spend.toLocaleString()}`}
                        />
                    </div>
                </div>

                <div className="rounded-card bg-card p-8 shadow-sm">
                    <h2 className="font-display text-lg font-semibold text-ink">
                        Recent bookings
                    </h2>
                    {recent_bookings.length === 0 ? (
                        <EmptyState
                            className="mt-4"
                            title="No court reservations yet"
                            description="Book a court to see your reservations here."
                        />
                    ) : (
                        <ul className="mt-4 space-y-3">
                            {recent_bookings.map((booking) => (
                                <li
                                    key={booking.id}
                                    className="flex items-center justify-between border-b border-line pb-3 text-sm text-ink last:border-0 last:pb-0"
                                >
                                    <span>
                                        {booking.sport} · {booking.booking_date}
                                    </span>
                                    <StatusBadge status={booking.status} />
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}

Show.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
