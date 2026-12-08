import { router } from '@inertiajs/react';
import { useState } from 'react';

import RescheduleBookingDialog from '@/components/admin/RescheduleBookingDialog';
import EmptyState from '@/components/ui/EmptyState';
import Modal from '@/components/ui/Modal';
import ReceiptViewer from '@/components/ui/ReceiptViewer';
import StatusBadge from '@/components/ui/StatusBadge';
import Pagination from '@/components/ui/Pagination';
import { formatCurrency, formatTime } from '@/lib/booking';
import { update as reservationsUpdate } from '@/routes/admin/bookings';
import type { BookingStatus, Paginated, Slot, Sport } from '@/types';

export type ReservationListItem = {
    id: number;
    customer: string;
    customer_phone: string | null;
    sport: Sport;
    booking_date: string;
    slots: Slot[];
    amount: number;
    status: BookingStatus;
    potential_conflict: boolean;
    block_reason: string | null;
    receipt_name: string | null;
    receipt_url: string | null;
    update_url: string;
};

type Props = {
    bookings: Paginated<ReservationListItem>;
    status: string;
    statusUrl: (value: string) => string;
    pageUrl: (page: number) => string;
    rates: Record<Sport, number>;
};

type StatusAction = {
    label: string;
    status: BookingStatus;
    style: 'primary' | 'danger' | 'neutral';
};

const FILTERS = [
    'All',
    'Pending',
    'Confirmed',
    'Blocked',
    'Cancelled',
] as const;

const ACTIONS: Record<BookingStatus, StatusAction[]> = {
    Pending: [
        { label: 'Confirm', status: 'Confirmed', style: 'primary' },
        { label: 'Block', status: 'Blocked', style: 'danger' },
        { label: 'Cancel', status: 'Cancelled', style: 'danger' },
    ],
    Confirmed: [
        { label: 'Reset to Pending', status: 'Pending', style: 'neutral' },
        { label: 'Cancel', status: 'Cancelled', style: 'danger' },
    ],
    Blocked: [
        { label: 'Reset to Pending', status: 'Pending', style: 'neutral' },
    ],
    Cancelled: [
        { label: 'Reset to Pending', status: 'Pending', style: 'neutral' },
    ],
};

const actionStyles: Record<StatusAction['style'], string> = {
    primary: 'border-primary/30 text-primary hover:bg-tint-1',
    danger: 'border-error/30 text-error hover:bg-error/5',
    neutral: 'border-line text-ink hover:bg-tint-1',
};

export default function ReservationsTable({
    bookings,
    status,
    statusUrl,
    pageUrl,
    rates,
}: Props) {
    const [receiptBooking, setReceiptBooking] =
        useState<ReservationListItem | null>(null);
    const [blockBooking, setBlockBooking] =
        useState<ReservationListItem | null>(null);
    const [rescheduleBooking, setRescheduleBooking] =
        useState<ReservationListItem | null>(null);
    const [reason, setReason] = useState('');
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);

    function selectFilter(value: string): void {
        router.get(
            statusUrl(value),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    function changeStatus(
        booking: ReservationListItem,
        target: BookingStatus,
        blockReason: string | null = null,
    ): void {
        if (processing) {
            return;
        }

        setProcessing(true);
        setError(null);

        router.visit(reservationsUpdate.url(booking.id), {
            method: 'patch',
            data: { status: target, reason: blockReason },
            preserveScroll: true,
            onSuccess: () => {
                setBlockBooking(null);
                setReason('');
                router.reload({ only: ['bookings'] });
            },
            onError: (errors) => {
                const message = errors.slots ?? errors.status;
                setError(
                    typeof message === 'string'
                        ? message
                        : 'The status could not be changed.',
                );
            },
            onFinish: () => setProcessing(false),
        });
    }

    function confirmBlock(): void {
        if (blockBooking === null) {
            return;
        }

        changeStatus(blockBooking, 'Blocked', reason.trim() || null);
    }

    return (
        <div className="space-y-4">
            <div
                className="flex flex-wrap gap-2"
                role="group"
                aria-label="Filter reservations by status"
            >
                {FILTERS.map((filter) => (
                    <button
                        key={filter}
                        type="button"
                        aria-pressed={status === filter}
                        onClick={() => selectFilter(filter)}
                        className={
                            status === filter
                                ? 'rounded-full bg-primary px-4 py-1.5 text-xs font-semibold text-white'
                                : 'rounded-full border border-line px-4 py-1.5 text-xs font-semibold text-muted hover:bg-tint-1 hover:text-ink'
                        }
                    >
                        {filter}
                    </button>
                ))}
            </div>

            {error && (
                <p
                    role="alert"
                    className="rounded-md bg-error/10 px-4 py-3 text-sm text-error"
                >
                    {error}
                </p>
            )}

            {bookings.data.length === 0 ? (
                <EmptyState
                    title="No reservations found"
                    description="No bookings match the selected status filter."
                />
            ) : (
                <div className="overflow-x-auto rounded-md border border-line">
                    <div className="min-w-[920px]">
                        <div className="hidden gap-4 border-b border-line bg-page/60 px-5 py-3 text-xs font-semibold tracking-wide text-muted uppercase lg:grid lg:grid-cols-[1.2fr_0.8fr_1fr_0.8fr_0.8fr_0.7fr_0.8fr_1.4fr]">
                            <span>Member / Customer</span>
                            <span>Sport</span>
                            <span>Court(s)</span>
                            <span>Date</span>
                            <span>Time(s)</span>
                            <span>Amount</span>
                            <span>Status</span>
                            <span className="lg:text-right">Actions</span>
                        </div>
                        {bookings.data.map((booking) => {
                            const courts = [
                                ...new Set(
                                    booking.slots.map((slot) => slot.court),
                                ),
                            ].join(', ');
                            const times = booking.slots
                                .map((slot) => formatTime(slot.time))
                                .join(', ');

                            return (
                                <div
                                    key={booking.id}
                                    className="grid gap-4 border-b border-line px-5 py-4 text-sm text-ink last:border-0 lg:grid-cols-[1.2fr_0.8fr_1fr_0.8fr_0.8fr_0.7fr_0.8fr_1.4fr] lg:items-center"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate font-semibold">
                                            {booking.customer}
                                        </p>
                                        <p className="mt-1 text-xs text-muted">
                                            #{booking.id}
                                        </p>
                                        {booking.customer_phone && (
                                            <p className="mt-1 truncate text-xs text-muted">
                                                {booking.customer_phone}
                                            </p>
                                        )}
                                    </div>
                                    <div>{booking.sport}</div>
                                    <div>{courts}</div>
                                    <div>{booking.booking_date}</div>
                                    <div>{times}</div>
                                    <div className="font-semibold">
                                        {formatCurrency(booking.amount)}
                                    </div>
                                    <div>
                                        <StatusBadge status={booking.status} />
                                        {booking.potential_conflict && (
                                            <p className="mt-1 text-xs font-semibold text-warning">
                                                Potential conflict
                                            </p>
                                        )}
                                        {booking.block_reason && (
                                            <p className="mt-1 text-xs text-error">
                                                {booking.block_reason}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2 lg:justify-end">
                                        {(booking.status === 'Pending' ||
                                            booking.status === 'Confirmed') && (
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setError(null);
                                                    setRescheduleBooking(
                                                        booking,
                                                    );
                                                }}
                                                className="rounded-md border border-line px-3 py-1.5 text-xs font-semibold text-primary hover:bg-tint-1"
                                            >
                                                Reschedule
                                            </button>
                                        )}
                                        {booking.receipt_url && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setReceiptBooking(booking)
                                                }
                                                className="rounded-md border border-line px-3 py-1.5 text-xs font-semibold text-primary hover:bg-tint-1"
                                            >
                                                View receipt
                                            </button>
                                        )}
                                        {ACTIONS[booking.status].map(
                                            (action) => (
                                                <button
                                                    key={action.status}
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => {
                                                        setError(null);
                                                        if (
                                                            action.status ===
                                                            'Blocked'
                                                        ) {
                                                            setReason('');
                                                            setBlockBooking(
                                                                booking,
                                                            );
                                                        } else {
                                                            changeStatus(
                                                                booking,
                                                                action.status,
                                                            );
                                                        }
                                                    }}
                                                    className={`rounded-md border px-3 py-1.5 text-xs font-semibold disabled:opacity-60 ${actionStyles[action.style]}`}
                                                >
                                                    {action.label}
                                                </button>
                                            ),
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            <Pagination meta={bookings} urlForPage={pageUrl} />

            <Modal
                open={blockBooking !== null}
                onClose={() => setBlockBooking(null)}
                title="Block booking"
                description="Optionally record why this reservation is being blocked."
                footer={
                    <>
                        <button
                            type="button"
                            onClick={() => setBlockBooking(null)}
                            disabled={processing}
                            className="rounded-md border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-tint-1 disabled:opacity-60"
                        >
                            Keep booking
                        </button>
                        <button
                            type="button"
                            onClick={confirmBlock}
                            disabled={processing}
                            className="rounded-md bg-error px-4 py-2 text-sm font-semibold text-white hover:bg-error/90 disabled:opacity-60"
                        >
                            {processing ? 'Blocking…' : 'Block booking'}
                        </button>
                    </>
                }
            >
                <label
                    htmlFor="block-reason"
                    className="block text-sm font-medium text-ink"
                >
                    Reason
                </label>
                <textarea
                    id="block-reason"
                    value={reason}
                    onChange={(event) => setReason(event.target.value)}
                    rows={3}
                    placeholder="e.g. Court maintenance"
                    className="mt-2 w-full rounded-md border border-line bg-page px-3 py-2 text-sm text-ink outline-none focus:border-primary"
                />
                {error && (
                    <p
                        role="alert"
                        className="mt-3 rounded-md bg-error/10 px-3 py-2 text-sm text-error"
                    >
                        {error}
                    </p>
                )}
            </Modal>

            <Modal
                open={rescheduleBooking !== null}
                onClose={() => setRescheduleBooking(null)}
                title="Reschedule booking"
                description="Choose a new date and court times for this reservation."
                className="max-w-[900px]"
            >
                {rescheduleBooking !== null && (
                    <RescheduleBookingDialog
                        booking={rescheduleBooking}
                        rates={rates}
                        onClose={() => setRescheduleBooking(null)}
                        onSuccess={() => {
                            setRescheduleBooking(null);
                            router.reload({ only: ['bookings'] });
                        }}
                    />
                )}
            </Modal>

            <Modal
                open={receiptBooking !== null}
                onClose={() => setReceiptBooking(null)}
                title="Payment receipt"
                description={
                    receiptBooking?.receipt_name ?? 'Uploaded payment receipt'
                }
                className="max-w-[820px]"
            >
                {receiptBooking?.receipt_url && (
                    <ReceiptViewer
                        url={receiptBooking.receipt_url}
                        fileName={receiptBooking.receipt_name ?? undefined}
                    />
                )}
            </Modal>
        </div>
    );
}
