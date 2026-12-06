import StatusBadge from '@/components/ui/StatusBadge';
import { formatCurrency, formatTime } from '@/lib/booking';
import type { BookingStatus, Sport } from '@/types';

export type BookingListItem = {
    id: number;
    sport: Sport;
    booking_date: string;
    status: BookingStatus;
    amount: number;
    receipt_name: string | null;
    receipt_url: string | null;
    can_cancel: boolean;
    cancel_url: string;
    slots: Array<{ court: string; time: string }>;
};

type BookingRowProps = {
    booking: BookingListItem;
    onViewReceipt: (booking: BookingListItem) => void;
    onCancel: (booking: BookingListItem) => void;
};

export default function BookingRow({
    booking,
    onViewReceipt,
    onCancel,
}: BookingRowProps) {
    const courts = [...new Set(booking.slots.map((slot) => slot.court))].join(
        ', ',
    );
    const times = booking.slots.map((slot) => formatTime(slot.time)).join(', ');

    return (
        <div className="grid gap-4 border-b border-line px-5 py-4 text-sm text-ink last:border-0 md:grid-cols-[1.4fr_1fr_1fr_0.8fr_auto] md:items-center">
            <div>
                <p className="font-semibold text-ink">{booking.sport}</p>
                <p className="mt-1 text-xs text-muted">
                    {booking.booking_date}
                </p>
            </div>
            <div>
                <p className="text-xs tracking-wide text-muted uppercase">
                    Court(s)
                </p>
                <p className="mt-1">{courts}</p>
            </div>
            <div>
                <p className="text-xs tracking-wide text-muted uppercase">
                    Time(s)
                </p>
                <p className="mt-1">{times}</p>
            </div>
            <div>
                <p className="text-xs tracking-wide text-muted uppercase">
                    Amount
                </p>
                <p className="mt-1 font-semibold">
                    {formatCurrency(booking.amount)}
                </p>
            </div>
            <div className="flex flex-wrap items-center gap-2 md:justify-end">
                <StatusBadge status={booking.status} />
                {booking.receipt_url ? (
                    <button
                        type="button"
                        onClick={() => onViewReceipt(booking)}
                        className="rounded-md border border-line px-3 py-1.5 text-xs font-semibold text-primary hover:bg-tint-1"
                    >
                        View receipt
                    </button>
                ) : (
                    <span className="rounded-md bg-page px-3 py-1.5 text-xs font-medium text-muted">
                        Receipt pending
                    </span>
                )}
                {booking.can_cancel && (
                    <button
                        type="button"
                        onClick={() => onCancel(booking)}
                        className="rounded-md border border-error/30 px-3 py-1.5 text-xs font-semibold text-error hover:bg-error/5"
                    >
                        Cancel
                    </button>
                )}
            </div>
        </div>
    );
}
