import { Head, setLayoutProps } from '@inertiajs/react';

import AppShell from '@/components/AppShell';
import ReservationsTable from '@/components/admin/ReservationsTable';
import type { ReservationListItem } from '@/components/admin/ReservationsTable';
import StatCard from '@/components/ui/StatCard';
import { formatCurrency } from '@/lib/booking';

type DashboardStatistics = {
    total_bookings: number;
    awaiting_confirmation: number;
    confirmed_revenue: number;
    total_pos_sales: number;
};

type Props = {
    bookings: ReservationListItem[];
    status: string;
    statistics: DashboardStatistics;
};

export default function Dashboard({ bookings, status, statistics }: Props) {
    setLayoutProps({ title: 'Admin Dashboard' });

    return (
        <>
            <Head title="Admin dashboard" />
            <div className="space-y-6">
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Total bookings"
                        value={statistics.total_bookings}
                        context="All reservations recorded"
                    />
                    <StatCard
                        label="Awaiting confirmation"
                        value={statistics.awaiting_confirmation}
                        context="Pending bookings"
                    />
                    <StatCard
                        label="Confirmed revenue"
                        value={formatCurrency(statistics.confirmed_revenue)}
                        context="Sum of confirmed bookings"
                    />
                    <StatCard
                        label="Total POS sales"
                        value={formatCurrency(statistics.total_pos_sales)}
                        context="All recorded sales"
                    />
                </div>

                <div className="rounded-card bg-card p-8 shadow-sm">
                    <h1 className="font-display text-2xl font-semibold text-ink">
                        Reservations
                    </h1>
                    <p className="mt-2 text-sm text-muted">
                        Review all reservations, verify receipts, and action
                        booking status changes.
                    </p>
                </div>

                <ReservationsTable bookings={bookings} status={status} />
            </div>
        </>
    );
}

Dashboard.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
