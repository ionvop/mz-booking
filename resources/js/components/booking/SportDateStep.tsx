import { cn } from '@/lib/utils';
import {
    formatCurrency,
    sportMetadata,
    SPORTS,
    todayInputValue,
} from '@/lib/booking';
import type { Sport } from '@/types';

type SportDateStepProps = {
    sport: Sport | null;
    date: string;
    rate: number;
    rates: Record<Sport, number>;
    availableCount: number;
    onSportChange: (sport: Sport) => void;
    onDateChange: (date: string) => void;
};

export default function SportDateStep({
    sport,
    date,
    rate,
    rates,
    availableCount,
    onSportChange,
    onDateChange,
}: SportDateStepProps) {
    const metadata = sportMetadata(sport);

    return (
        <div className="space-y-6">
            <section aria-labelledby="sport-heading">
                <h2
                    id="sport-heading"
                    className="font-display text-xl font-semibold text-ink"
                >
                    Choose your sport
                </h2>
                <p className="mt-1 text-sm text-muted">
                    Pick the court type you want to reserve.
                </p>

                <div className="mt-4 grid gap-4 sm:grid-cols-2">
                    {SPORTS.map((entry) => {
                        const selected = sport === entry.label;

                        return (
                            <button
                                key={entry.label}
                                type="button"
                                aria-pressed={selected}
                                onClick={() => onSportChange(entry.label)}
                                className={cn(
                                    'overflow-hidden rounded-card border bg-card text-left shadow-sm transition',
                                    'hover:border-primary focus-visible:border-primary',
                                    selected
                                        ? 'border-primary ring-2 ring-primary/20'
                                        : 'border-line',
                                )}
                            >
                                <img
                                    src={entry.image}
                                    alt={`${entry.label} court`}
                                    className="h-36 w-full object-cover"
                                />
                                <div className="p-4">
                                    <div className="flex items-start justify-between gap-2">
                                        <h3 className="font-display text-lg font-semibold text-ink">
                                            {entry.label}
                                        </h3>
                                        <span
                                            className={cn(
                                                'rounded-full px-2 py-0.5 text-[10px] font-semibold tracking-wide uppercase',
                                                selected
                                                    ? 'bg-primary text-card'
                                                    : 'bg-tint-2 text-dark',
                                            )}
                                        >
                                            {selected ? 'Selected' : 'Choose'}
                                        </span>
                                    </div>
                                    <p className="mt-2 text-sm text-muted">
                                        {entry.description}
                                    </p>
                                    <p className="mt-3 font-display text-base font-semibold text-primary">
                                        {formatCurrency(rates[entry.label])}
                                        <span className="text-xs font-normal text-muted">
                                            {' '}
                                            / hour
                                        </span>
                                    </p>
                                </div>
                            </button>
                        );
                    })}
                </div>
            </section>

            <section aria-labelledby="date-heading">
                <h2
                    id="date-heading"
                    className="font-display text-xl font-semibold text-ink"
                >
                    Choose a date
                </h2>
                <p className="mt-1 text-sm text-muted">
                    Bookings are open for today and future dates.
                </p>
                <label
                    htmlFor="booking-date"
                    className="mt-4 block text-sm font-medium text-ink"
                >
                    Booking date
                </label>
                <input
                    id="booking-date"
                    type="date"
                    min={todayInputValue()}
                    value={date}
                    onChange={(event) => onDateChange(event.target.value)}
                    className="mt-1 w-full max-w-xs rounded-md border border-line bg-card px-3 py-2 text-sm text-ink sm:max-w-sm"
                />
            </section>

            <section
                aria-label="Selection summary"
                className="rounded-card border border-line bg-tint-1 p-5"
            >
                <p className="text-[10px] font-semibold tracking-widest text-dark uppercase">
                    Live summary
                </p>
                <dl className="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted">Sport</dt>
                        <dd className="font-semibold text-ink">
                            {metadata?.label ?? 'Not selected'}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted">Date</dt>
                        <dd className="font-semibold text-ink">
                            {date || 'Not selected'}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted">Rate</dt>
                        <dd className="font-semibold text-ink">
                            {rate > 0 ? `${formatCurrency(rate)}/hour` : '—'}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted">Available slots</dt>
                        <dd className="font-semibold text-ink">
                            {sport === null || date === ''
                                ? '—'
                                : availableCount}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    );
}
