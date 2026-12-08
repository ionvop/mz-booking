import { cn } from '@/lib/utils';
import {
    courtsForSport,
    formatCurrency,
    formatTime,
    formatTimeRange,
    SLOT_TIMES,
} from '@/lib/booking';
import type { AvailabilityCell, AvailabilityState, Slot, Sport } from '@/types';

type AvailabilityGridProps = {
    sport: Sport | null;
    cells: readonly AvailabilityCell[];
    selectedSlots: readonly Slot[];
    rate: number;
    loading: boolean;
    error: string | null;
    conflictMessage: string | null;
    onToggleSlot: (slot: Slot) => void;
    onRetry: () => void;
};

type CellState = AvailabilityState | 'Selected';

const stateStyles: Record<CellState, string> = {
    Available:
        'border-line bg-card text-dark hover:border-primary hover:bg-tint-1',
    Selected: 'border-primary bg-primary text-card',
    Pending:
        'border-warning bg-warning-bg text-warning hover:border-warning hover:bg-warning/10',
    Booked: 'border-line bg-error-bg text-error cursor-not-allowed',
    Closed: 'border-line bg-page text-muted cursor-not-allowed',
};

const legend: readonly { state: CellState; label: string }[] = [
    { state: 'Available', label: 'Available' },
    { state: 'Selected', label: 'Selected' },
    { state: 'Pending', label: 'Pending' },
    { state: 'Booked', label: 'Booked' },
    { state: 'Closed', label: 'Closed' },
];

function cellState(
    cell: AvailabilityCell | undefined,
    selected: boolean,
): CellState {
    if (cell === undefined) {
        return 'Closed';
    }

    if (selected) {
        return 'Selected';
    }

    return cell.state;
}

export default function AvailabilityGrid({
    sport,
    cells,
    selectedSlots,
    rate,
    loading,
    error,
    conflictMessage,
    onToggleSlot,
    onRetry,
}: AvailabilityGridProps) {
    const courts = courtsForSport(sport);
    const selectedKeys = new Set(
        selectedSlots.map((slot) => `${slot.court}|${slot.time}`),
    );
    const cellMap = new Map(
        cells.map((cell) => [`${cell.court}|${cell.time}`, cell]),
    );
    const total = rate * selectedSlots.length;
    const hasPendingSelection = selectedSlots.some((slot) => {
        const cell = cellMap.get(`${slot.court}|${slot.time}`);
        return cell?.state === 'Pending';
    });

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="font-display text-xl font-semibold text-ink">
                        Pick your slots
                    </h2>
                    <p className="mt-1 text-sm text-muted">
                        Select one or more available court times.
                    </p>
                </div>
                <div className="rounded-md bg-tint-1 px-3 py-2 text-sm">
                    <span className="text-muted">Running total: </span>
                    <span className="font-display font-semibold text-primary">
                        {formatCurrency(total)}
                    </span>
                </div>
            </div>

            {conflictMessage && (
                <div
                    role="alert"
                    className="rounded-md border border-error bg-error-bg px-4 py-3 text-sm text-error"
                >
                    {conflictMessage}
                </div>
            )}

            {hasPendingSelection && (
                <div
                    role="status"
                    className="rounded-md border border-warning bg-warning-bg px-4 py-3 text-sm text-warning"
                >
                    One or more selected slots have a pending booking. If that
                    booking is confirmed, your booking may be rescheduled.
                </div>
            )}

            {error && (
                <div
                    role="alert"
                    className="flex flex-wrap items-center justify-between gap-3 rounded-md border border-error bg-error-bg px-4 py-3 text-sm text-error"
                >
                    <span>{error}</span>
                    <button
                        type="button"
                        onClick={onRetry}
                        className="rounded-md border border-error px-3 py-1 text-xs font-semibold hover:bg-error/10"
                    >
                        Retry
                    </button>
                </div>
            )}

            <div
                aria-label="Court availability"
                className="relative overflow-x-auto rounded-card border border-line bg-card shadow-sm"
            >
                <table className="w-full min-w-[560px] border-collapse text-center text-xs">
                    <thead>
                        <tr>
                            <th
                                scope="col"
                                className="min-w-24 border-r border-b border-line bg-tint-2 px-3 py-3 font-semibold text-dark min-[651px]:sticky min-[651px]:top-0 min-[651px]:left-0 min-[651px]:z-20"
                            >
                                Time
                            </th>
                            {courts.map((court) => (
                                <th
                                    key={court}
                                    scope="col"
                                    className="min-w-28 border-b border-line bg-tint-2 px-3 py-3 font-semibold text-dark min-[651px]:sticky min-[651px]:top-0 min-[651px]:z-10"
                                >
                                    {court}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {SLOT_TIMES.map((time) => (
                            <tr key={time}>
                                <th
                                    scope="row"
                                    className="min-w-36 border-r border-b border-line bg-tint-1 px-2 py-2 text-[11px] font-medium text-dark min-[651px]:sticky min-[651px]:left-0 min-[651px]:z-10"
                                >
                                    <span className="block whitespace-nowrap">
                                        {formatTimeRange(time)}
                                    </span>
                                </th>
                                {courts.map((court) => {
                                    const key = `${court}|${time}`;
                                    const cell = cellMap.get(key);
                                    const selected = selectedKeys.has(key);
                                    const state = cellState(cell, selected);
                                    const cellRate = cell?.rate ?? rate;
                                    const disabled =
                                        state === 'Booked' ||
                                        state === 'Closed';

                                    return (
                                        <td
                                            key={court}
                                            className="border-b border-line p-1.5"
                                        >
                                            <button
                                                type="button"
                                                disabled={disabled}
                                                aria-pressed={selected}
                                                aria-label={`${court} at ${formatTime(time)}, ${formatCurrency(cellRate)}: ${state}`}
                                                onClick={() =>
                                                    onToggleSlot({
                                                        court,
                                                        time,
                                                    })
                                                }
                                                className={cn(
                                                    'flex w-full flex-col items-center justify-center gap-0.5 rounded-md border px-2 py-2 text-[11px] font-semibold transition',
                                                    stateStyles[state],
                                                )}
                                            >
                                                <span className="whitespace-nowrap">
                                                    {formatTime(time)}
                                                </span>
                                                <span className="text-[10px] font-normal opacity-80">
                                                    {formatCurrency(cellRate)}
                                                </span>
                                                <span className="whitespace-nowrap">
                                                    {state}
                                                </span>
                                            </button>
                                        </td>
                                    );
                                })}
                            </tr>
                        ))}
                    </tbody>
                </table>

                {loading && (
                    <div
                        role="status"
                        className="absolute inset-0 grid place-items-center bg-card/70 text-sm text-muted"
                    >
                        <span className="animate-pulse">
                            Loading availability…
                        </span>
                    </div>
                )}
            </div>

            <div className="flex flex-wrap items-center gap-4 rounded-card border border-line bg-card px-4 py-3">
                <span className="text-xs font-semibold text-muted">Legend</span>
                {legend.map((item) => (
                    <span
                        key={item.state}
                        className="inline-flex items-center gap-2 text-xs text-ink"
                    >
                        <span
                            aria-hidden="true"
                            className={cn(
                                'h-3 w-3 rounded-sm border',
                                stateStyles[item.state],
                            )}
                        />
                        {item.label}
                    </span>
                ))}
            </div>
        </div>
    );
}
