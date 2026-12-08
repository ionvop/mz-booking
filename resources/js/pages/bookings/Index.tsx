import { Head, router, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';

import AppShell from '@/components/AppShell';
import BookingRow from '@/components/booking/BookingRow';
import type { BookingListItem } from '@/components/booking/BookingRow';
import EmptyState from '@/components/ui/EmptyState';
import Modal from '@/components/ui/Modal';
import Pagination from '@/components/ui/Pagination';
import ReceiptViewer from '@/components/ui/ReceiptViewer';
import {
    create as bookingsCreate,
    cancel,
    index as bookingsIndex,
} from '@/routes/bookings';
import type { Paginated } from '@/types';

type Props = {
    bookings: Paginated<BookingListItem>;
};

export default function Index({ bookings }: Props) {
    setLayoutProps({ title: 'My Bookings' });

    const [receiptBooking, setReceiptBooking] =
        useState<BookingListItem | null>(null);
    const [cancelBooking, setCancelBooking] = useState<BookingListItem | null>(
        null,
    );
    const [processing, setProcessing] = useState(false);
    const [cancelError, setCancelError] = useState<string | null>(null);

    function confirmCancel(): void {
        if (cancelBooking === null || processing) {
            return;
        }

        const booking = cancelBooking;
        setProcessing(true);
        setCancelError(null);

        router.visit(cancel.url(booking.id), {
            method: 'put',
            preserveScroll: true,
            onSuccess: () => {
                setCancelBooking(null);
                router.reload({ only: ['bookings', 'bookingsCount'] });
            },
            onError: (errors) => {
                const message = errors.booking;
                setCancelError(
                    typeof message === 'string'
                        ? message
                        : 'This booking can no longer be cancelled.',
                );
            },
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <>
            <Head title="My bookings" />
            <div className="space-y-6">
                <div className="rounded-card bg-card p-8 shadow-sm">
                    <h1 className="font-display text-2xl font-semibold text-ink">
                        My bookings
                    </h1>
                    <p className="mt-2 text-sm text-muted">
                        Review your reservations, view receipts, and cancel
                        eligible bookings.
                    </p>
                </div>

                {bookings.data.length === 0 ? (
                    <EmptyState
                        title="No bookings yet"
                        description="Book a court to see your reservations here."
                        action={
                            <a
                                href={bookingsCreate.url()}
                                className="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary/90"
                            >
                                Book a Court
                            </a>
                        }
                    />
                ) : (
                    <div className="overflow-hidden rounded-card bg-card shadow-sm">
                        <div className="hidden gap-4 border-b border-line bg-page/60 px-5 py-3 text-xs font-semibold tracking-wide text-muted uppercase md:grid md:grid-cols-[1.4fr_1fr_1fr_0.8fr_auto]">
                            <span>Sport / Date</span>
                            <span>Court(s)</span>
                            <span>Time(s)</span>
                            <span>Amount</span>
                            <span className="md:text-right">Details</span>
                        </div>
                        {bookings.data.map((booking) => (
                            <BookingRow
                                key={booking.id}
                                booking={booking}
                                onViewReceipt={setReceiptBooking}
                                onCancel={(item) => {
                                    setCancelError(null);
                                    setCancelBooking(item);
                                }}
                            />
                        ))}
                    </div>
                )}

                <Pagination
                    meta={bookings}
                    urlForPage={(page) =>
                        bookingsIndex.url({ query: { bookings_page: page } })
                    }
                />
            </div>

            <Modal
                open={receiptBooking !== null}
                onClose={() => setReceiptBooking(null)}
                title="Payment receipt"
                description={
                    receiptBooking?.receipt_name ?? 'Uploaded payment receipt'
                }
            >
                {receiptBooking?.receipt_url && (
                    <ReceiptViewer
                        url={receiptBooking.receipt_url}
                        fileName={receiptBooking.receipt_name ?? undefined}
                    />
                )}
            </Modal>

            <Modal
                open={cancelBooking !== null}
                onClose={() => setCancelBooking(null)}
                title="Cancel booking?"
                description="This will release the court slots for re-booking. The booking remains in your history."
                footer={
                    <>
                        <button
                            type="button"
                            onClick={() => setCancelBooking(null)}
                            disabled={processing}
                            className="rounded-md border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-tint-1 disabled:opacity-60"
                        >
                            Keep booking
                        </button>
                        <button
                            type="button"
                            onClick={confirmCancel}
                            disabled={processing}
                            className="rounded-md bg-error px-4 py-2 text-sm font-semibold text-white hover:bg-error/90 disabled:opacity-60"
                        >
                            {processing ? 'Cancelling…' : 'Cancel booking'}
                        </button>
                    </>
                }
            >
                {cancelBooking && (
                    <p className="text-sm text-ink">
                        {cancelBooking.sport} on {cancelBooking.booking_date} ·{' '}
                        {cancelBooking.slots.length}{' '}
                        {cancelBooking.slots.length === 1 ? 'slot' : 'slots'}
                    </p>
                )}
                {cancelError && (
                    <p
                        role="alert"
                        className="mt-3 rounded-md bg-error/10 px-3 py-2 text-sm text-error"
                    >
                        {cancelError}
                    </p>
                )}
            </Modal>
        </>
    );
}

Index.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
