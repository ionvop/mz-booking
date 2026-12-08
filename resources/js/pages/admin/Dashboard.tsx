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
import type { Paginated, Sport } from '@/types';

type DashboardStatistics = {
    total_bookings: number;
    awaiting_confirmation: number;
    confirmed_revenue: number;
    potential_conflicts: number;
    total_pos_sales: number;
};

export type DashboardProps = {
    bookings: Paginated<ReservationListItem>;
    users: Paginated<ManagedUser>;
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
            <div className="space-y-5">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <p className="text-[10px] font-bold tracking-widest text-muted uppercase">
                            Administration
                        </p>
                        <h1 className="mt-1 font-display text-2xl font-semibold text-ink sm:text-[28px]">
                            Booking dashboard
                        </h1>
                        <p className="mt-2 text-sm text-muted">
                            Confirm reservations, manage availability, and
                            control court rates.
                        </p>
                    </div>
                    <span className="shrink-0 rounded-full bg-tint-3 px-3 py-2 text-[10px] font-bold tracking-widest text-success">
                        {isAdmin ? 'Admin' : 'Staff'}
                    </span>
                </div>

                <div
                    className={
                        isAdmin
                            ? 'grid gap-4 sm:grid-cols-2 lg:grid-cols-5'
                            : 'grid sm:grid-cols-2 lg:grid-cols-3 gap-4'
                    }
                >
                    <StatCard
                        label="Total bookings"
                        value={statistics.total_bookings}
                        context="All reservations"
                        className="border border-line shadow-none"
                    />
                    <StatCard
                        label="Awaiting confirmation"
                        value={statistics.awaiting_confirmation}
                        context="Needs your review"
                        className="border border-line shadow-none"
                    />
                    <StatCard
                        label="Potential conflicts"
                        value={statistics.potential_conflicts}
                        context="Overlapping bookings"
                        className="border border-line shadow-none"
                    />
                    {isAdmin && (
                        <>
                            <StatCard
                                label="Confirmed revenue"
                                value={formatCurrency(
                                    statistics.confirmed_revenue,
                                )}
                                context="Current bookings"
                                className="border border-line shadow-none"
                            />
                            <StatCard
                                label="Total POS sales"
                                value={formatCurrency(
                                    statistics.total_pos_sales,
                                )}
                                context="Completed sales"
                                className="border border-line shadow-none"
                            />
                        </>
                    )}
                </div>

                <section className="min-w-0 rounded-card border border-line bg-card p-5 sm:p-6">
                    <div className="mb-5 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p className="text-[10px] font-bold tracking-widest text-muted uppercase">
                                Reservations
                            </p>
                            <h2 className="mt-1 font-display text-lg font-semibold text-ink">
                                Monitor bookings
                            </h2>
                        </div>
                    </div>
                    <ReservationsTable
                        bookings={bookings}
                        status={status}
                        rates={rates}
                        statusUrl={(value) =>
                            isAdmin
                                ? adminDashboard.url({
                                      query: { status: value },
                                  })
                                : staffDashboard.url({
                                      query: { status: value },
                                  })
                        }
                        pageUrl={(page) =>
                            isAdmin
                                ? adminDashboard.url({
                                      query: { status, bookings_page: page },
                                  })
                                : staffDashboard.url({
                                      query: { status, bookings_page: page },
                                  })
                        }
                    />
                </section>

                <div className="grid min-w-0 gap-5 lg:grid-cols-2">
                    <div className="flex min-w-0 flex-col gap-5">
                        <section className="rounded-card border border-line bg-card p-5 sm:p-6">
                            <div>
                                <p className="text-[10px] font-bold tracking-widest text-muted uppercase">
                                    Staff action
                                </p>
                                <h2 className="mt-1 font-display text-lg font-semibold text-ink">
                                    Book a court
                                </h2>
                            </div>
                            <p className="mt-3 text-sm leading-6 text-muted">
                                Reserve a court for an in-person guest. Walk-in
                                bookings are confirmed immediately.
                            </p>
                            <button
                                type="button"
                                onClick={() => setWalkInOpen(true)}
                                className="mt-5 w-full rounded-md bg-primary px-4 py-2.5 text-sm font-semibold text-card hover:bg-dark"
                            >
                                Record walk-in booking
                            </button>
                        </section>
                        {isAdmin && (
                            <UserRoleManagement
                                users={users}
                                pageUrl={(page) =>
                                    adminDashboard.url({
                                        query: { users_page: page },
                                    })
                                }
                            />
                        )}
                    </div>
                    {isAdmin && (
                        <div className="min-w-0">
                            <ScheduleControls
                                sports={sports}
                                rates={rates}
                                closedCourts={closed_courts}
                            />
                        </div>
                    )}
                </div>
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
