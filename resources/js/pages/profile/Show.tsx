import { Head, setLayoutProps } from '@inertiajs/react';

import AppShell from '@/components/AppShell';
import AccountDetails from '@/components/profile/AccountDetails';
import NotificationToggle from '@/components/profile/NotificationToggle';
import PasswordChange from '@/components/profile/PasswordChange';
import ProfileCard from '@/components/profile/ProfileCard';
import RecentBookings, {
    type RecentBooking,
} from '@/components/profile/RecentBookings';
import StatCard from '@/components/ui/StatCard';
import { formatCurrency } from '@/lib/booking';
import type { User } from '@/types';

type ProfileStatistics = {
    total_bookings: number;
    confirmed_bookings: number;
    total_spend: number;
};

type ProfileUser = User & {
    has_password: boolean;
};

type Props = {
    user: ProfileUser;
    statistics: ProfileStatistics;
    recent_bookings: RecentBooking[];
};

export default function Show({ user, statistics, recent_bookings }: Props) {
    setLayoutProps({ title: 'My Profile' });

    return (
        <>
            <Head title="Profile" />
            <div className="space-y-5">
                <h1 className="font-display text-2xl font-semibold text-ink">
                    My profile
                </h1>

                <div className="grid items-start gap-5 min-[900px]:grid-cols-[230px_minmax(0,1fr)] xl:grid-cols-[280px_minmax(0,1fr)]">
                    <ProfileCard user={user} />

                    <div className="min-w-0 space-y-5">
                        <div className="grid grid-cols-1 gap-3 min-[651px]:grid-cols-3">
                            <StatCard
                                label="Total bookings"
                                value={statistics.total_bookings}
                                context="Reservations made"
                            />
                            <StatCard
                                label="Confirmed bookings"
                                value={statistics.confirmed_bookings}
                                context="Approved reservations"
                            />
                            <StatCard
                                label="Total spend"
                                value={formatCurrency(statistics.total_spend)}
                                context="Across confirmed bookings"
                            />
                        </div>

                        <AccountDetails user={user} />
                        <PasswordChange hasPassword={user.has_password} />

                        {(user.role === 'staff' || user.role === 'admin') && (
                            <section className="rounded-card bg-card p-5 shadow-sm sm:p-6">
                                <div className="mb-4">
                                    <h2 className="font-display text-lg font-semibold text-ink">
                                        Notifications
                                    </h2>
                                    <p className="mt-1 text-sm text-muted">
                                        Choose whether to receive new booking
                                        emails.
                                    </p>
                                </div>
                                <NotificationToggle
                                    enabled={user.notifications_enabled}
                                    email={user.email}
                                />
                            </section>
                        )}

                        <RecentBookings bookings={recent_bookings} />
                    </div>
                </div>
            </div>
        </>
    );
}

Show.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
