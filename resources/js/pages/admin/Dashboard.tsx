import { Head, setLayoutProps } from '@inertiajs/react';

import AppShell from '@/components/AppShell';
import ReservationsTable from '@/components/admin/ReservationsTable';
import type { ReservationListItem } from '@/components/admin/ReservationsTable';

type Props = {
    bookings: ReservationListItem[];
    status: string;
};

export default function Dashboard({ bookings, status }: Props) {
    setLayoutProps({ title: 'Admin Dashboard' });

    return (
        <>
            <Head title="Admin dashboard" />
            <div className="space-y-6">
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
