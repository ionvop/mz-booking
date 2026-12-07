import { useState } from 'react';
import { Head, setLayoutProps, usePage } from '@inertiajs/react';

import AppShell from '@/components/AppShell';
import ReservationsTable from '@/components/admin/ReservationsTable';
import type { ReservationListItem } from '@/components/admin/ReservationsTable';
import ScheduleControls from '@/components/admin/ScheduleControls';
import UserRoleManagement from '@/components/admin/UserRoleManagement';
import type { ManagedUser } from '@/components/admin/UserRoleManagement';
import WalkInBookingForm from '@/components/admin/WalkInBookingForm';
import Modal from '@/components/ui/Modal';
import StatCard from '@/components/ui/StatCard';
import { formatCurrency } from '@/lib/booking';
import { dashboard as adminDashboard } from '@/routes/admin';
import { dashboard as staffDashboard } from '@/routes/staff';
import type { Sport } from '@/types';

type DashboardStatistics = {
    total_bookings: number;
    awaiting_confirmation: number;
    confirmed_revenue: number;
    total_pos_sales: number;
};

export type DashboardProps = {
    bookings: ReservationListItem[];
    users: ManagedUser[];
    status: string;
    statistics: DashboardStatistics;
    slot_times: string[];
    sports: { value: Sport; label: string; courts: string[] }[];
    rates: Record<Sport, number>;
    closed_courts: Record<Sport, string[]>;
};

export default function Dashboard({
    bookings,
    users,
    status,
    statistics,
    slot_times,
    sports,
    rates,
    closed_courts,
}: DashboardProps) {
    const [walkInOpen, setWalkInOpen] = useState(false);
    const isAdmin = usePage().props.auth.user?.role === 'admin';
    setLayoutProps({ title: isAdmin ? 'Admin Dashboard' : 'Staff Dashboard' });

    return (
        <>
            <Head title={isAdmin ? 'Admin dashboard' : 'Staff dashboard'} />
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

                {isAdmin && (
                    <>
                        <ScheduleControls
                            sports={sports}
                            rates={rates}
                            closedCourts={closed_courts}
                        />
                        <UserRoleManagement users={users} />
                    </>
                )}

                <div className="flex flex-wrap items-start justify-between gap-4 rounded-card bg-card p-8 shadow-sm">
                    <div>
                        <h1 className="font-display text-2xl font-semibold text-ink">
                            Reservations
                        </h1>
                        <p className="mt-2 text-sm text-muted">
                            Review all reservations, verify receipts, and action
                            booking status changes.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={() => setWalkInOpen(true)}
                        className="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-card hover:bg-dark"
                    >
                        Record walk-in booking
                    </button>
                </div>

                <ReservationsTable
                    bookings={bookings}
                    status={status}
                    statusUrl={(value) => isAdmin
                        ? adminDashboard.url({ query: { status: value } })
                        : staffDashboard.url({ query: { status: value } })}
                />
            </div>

            <Modal
                open={walkInOpen}
                onClose={() => setWalkInOpen(false)}
                title="Record walk-in booking"
                description="Reserve a court for an in-person guest."
            >
                <WalkInBookingForm
                    slotTimes={slot_times}
                    sports={sports}
                    onSuccess={() => setWalkInOpen(false)}
                    onCancel={() => setWalkInOpen(false)}
                />
            </Modal>
        </>
    );
}

Dashboard.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
