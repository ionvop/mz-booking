import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';
import {
    courtsForSport,
    formatCurrency,
    formatTime,
    sportMetadata,
} from '@/lib/booking';
import type { Slot, Sport } from '@/types';

type BookingSummaryProps = {
    sport: Sport | null;
    date: string;
    slots: readonly Slot[];
    rate: number;
    children?: ReactNode;
    className?: string;
};

function formatDate(date: string): string {
    if (date === '') {
        return 'Not selected';
    }

    const parsed = new Date(`${date}T12:00:00`);

    return Number.isNaN(parsed.getTime())
        ? date
        : parsed.toLocaleDateString('en-PH', {
              weekday: 'short',
              month: 'short',
              day: 'numeric',
              year: 'numeric',
          });
}

export default function BookingSummary({
    sport,
    date,
    slots,
    rate,
    children,
    className,
}: BookingSummaryProps) {
    const metadata = sportMetadata(sport);
    const total = rate * slots.length;

    return (
        <aside
            aria-label="Booking summary"
            className={cn(
                'rounded-card border border-line bg-card shadow-sm',
                'max-[650px]:fixed max-[650px]:inset-x-0 max-[650px]:bottom-0 max-[650px]:z-20 max-[650px]:rounded-b-none max-[650px]:border-x-0 max-[650px]:border-b-0 max-[650px]:px-4 max-[650px]:py-3 max-[650px]:shadow-[0_-4px_16px_rgba(17,17,17,0.08)]',
                'min-[651px]:sticky min-[651px]:top-24 min-[651px]:p-5',
                className,
            )}
        >
            <div className="flex items-center gap-3">
                {metadata ? (
                    <img
                        src={metadata.image}
                        alt={`${metadata.label} court`}
                        className="h-14 w-14 shrink-0 rounded-md object-cover max-[650px]:h-10 max-[650px]:w-10"
                    />
                ) : (
                    <div className="grid h-14 w-14 shrink-0 place-items-center rounded-md bg-tint-1 text-xs text-muted max-[650px]:h-10 max-[650px]:w-10">
                        No sport
                    </div>
                )}
                <div className="min-w-0">
                    <p className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                        Your booking
                    </p>
                    <p className="truncate font-display text-lg font-semibold text-ink">
                        {metadata?.label ?? 'Choose a sport'}
                    </p>
                </div>
            </div>

            <div className="mt-4 space-y-2 text-sm max-[650px]:hidden">
                <div className="flex justify-between gap-3">
                    <span className="text-muted">Date</span>
                    <span className="text-right font-medium text-ink">
                        {formatDate(date)}
                    </span>
                </div>
                <div className="flex justify-between gap-3">
                    <span className="text-muted">Rate</span>
                    <span className="font-medium text-ink">
                        {formatCurrency(rate)}/hour
                    </span>
                </div>
                <div className="flex justify-between gap-3">
                    <span className="text-muted">Courts</span>
                    <span className="text-right font-medium text-ink">
                        {courtsForSport(sport).join(', ') || '—'}
                    </span>
                </div>
            </div>

            <div className="mt-4 border-t border-line pt-4 max-[650px]:mt-3 max-[650px]:pt-3">
                <p className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                    Selected slots ({slots.length})
                </p>
                {slots.length === 0 ? (
                    <p className="mt-1 text-xs text-muted">
                        No slots selected yet.
                    </p>
                ) : (
                    <ul className="mt-2 space-y-1">
                        {slots.map((slot) => (
                            <li
                                key={`${slot.court}-${slot.time}`}
                                className="flex justify-between gap-2 text-xs text-ink"
                            >
                                <span>{slot.court}</span>
                                <span className="text-muted">
                                    {formatTime(slot.time)}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            <div className="mt-4 flex items-center justify-between border-t border-line pt-4 max-[650px]:mt-3 max-[650px]:pt-3">
                <span className="text-sm font-semibold text-ink">Total</span>
                <span className="font-display text-xl font-semibold text-primary">
                    {formatCurrency(total)}
                </span>
            </div>

            {children && (
                <div className="mt-4 max-[650px]:hidden">{children}</div>
            )}
        </aside>
    );
}
