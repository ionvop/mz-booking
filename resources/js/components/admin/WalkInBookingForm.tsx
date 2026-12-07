import { useEffect } from 'react';
import type { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';

import { walkIn } from '@/routes/admin/bookings';
import { formatTime, todayInputValue } from '@/lib/booking';
import type { Sport } from '@/types';

export type WalkInSportOption = {
    value: Sport;
    label: string;
    courts: readonly string[];
};

type WalkInBookingFormProps = {
    slotTimes: readonly string[];
    sports: readonly WalkInSportOption[];
    onSuccess: () => void;
    onCancel: () => void;
};

const inputClass =
    'mt-1 w-full rounded-md border border-line bg-card px-3 py-2 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';

export default function WalkInBookingForm({
    slotTimes,
    sports,
    onSuccess,
    onCancel,
}: WalkInBookingFormProps) {
    const form = useForm({
        customer_name: '',
        sport: sports[0]?.value ?? 'Badminton',
        court: sports[0]?.courts[0] ?? '',
        date: todayInputValue(),
        time: slotTimes[0] ?? '',
    });

    const selectedSport = sports.find(
        (option) => option.value === form.data.sport,
    );
    const courts = selectedSport?.courts ?? [];

    useEffect(() => {
        if (!courts.includes(form.data.court)) {
            form.setData('court', courts[0] ?? '');
        }
        // Reset the court only when the selected sport changes.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data.sport]);

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        form.post(walkIn.url(), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onSuccess();
            },
        });
    }

    const generalErrors = Object.entries(form.errors).filter(
        ([field]) =>
            !['customer_name', 'sport', 'court', 'date', 'time'].includes(
                field,
            ),
    );

    return (
        <form onSubmit={submit} className="space-y-4">
            <p className="rounded-md border border-line bg-tint-1 px-3 py-2 text-sm text-muted">
                Walk-in bookings are confirmed immediately and need no receipt.
                The amount is calculated from the current rate for one hour.
            </p>

            <div>
                <label
                    htmlFor="walk-in-customer"
                    className="block text-sm font-medium text-ink"
                >
                    Customer name
                </label>
                <input
                    id="walk-in-customer"
                    type="text"
                    maxLength={255}
                    value={form.data.customer_name}
                    onChange={(event) =>
                        form.setData('customer_name', event.target.value)
                    }
                    aria-invalid={form.errors.customer_name ? true : undefined}
                    aria-describedby={
                        form.errors.customer_name
                            ? 'walk-in-customer-error'
                            : undefined
                    }
                    className={inputClass}
                    placeholder="e.g. Juan Dela Cruz"
                />
                {form.errors.customer_name && (
                    <p
                        id="walk-in-customer-error"
                        role="alert"
                        className="mt-1 text-sm text-error"
                    >
                        {form.errors.customer_name}
                    </p>
                )}
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div>
                    <label
                        htmlFor="walk-in-sport"
                        className="block text-sm font-medium text-ink"
                    >
                        Sport
                    </label>
                    <select
                        id="walk-in-sport"
                        value={form.data.sport}
                        onChange={(event) =>
                            form.setData('sport', event.target.value as Sport)
                        }
                        aria-invalid={form.errors.sport ? true : undefined}
                        aria-describedby={
                            form.errors.sport
                                ? 'walk-in-sport-error'
                                : undefined
                        }
                        className={inputClass}
                    >
                        {sports.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                    {form.errors.sport && (
                        <p
                            id="walk-in-sport-error"
                            role="alert"
                            className="mt-1 text-sm text-error"
                        >
                            {form.errors.sport}
                        </p>
                    )}
                </div>

                <div>
                    <label
                        htmlFor="walk-in-court"
                        className="block text-sm font-medium text-ink"
                    >
                        Court
                    </label>
                    <select
                        id="walk-in-court"
                        value={form.data.court}
                        onChange={(event) =>
                            form.setData('court', event.target.value)
                        }
                        aria-invalid={form.errors.court ? true : undefined}
                        aria-describedby={
                            form.errors.court
                                ? 'walk-in-court-error'
                                : undefined
                        }
                        className={inputClass}
                    >
                        {courts.map((court) => (
                            <option key={court} value={court}>
                                {court}
                            </option>
                        ))}
                    </select>
                    {form.errors.court && (
                        <p
                            id="walk-in-court-error"
                            role="alert"
                            className="mt-1 text-sm text-error"
                        >
                            {form.errors.court}
                        </p>
                    )}
                </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div>
                    <label
                        htmlFor="walk-in-date"
                        className="block text-sm font-medium text-ink"
                    >
                        Date
                    </label>
                    <input
                        id="walk-in-date"
                        type="date"
                        min={todayInputValue()}
                        value={form.data.date}
                        onChange={(event) =>
                            form.setData('date', event.target.value)
                        }
                        aria-invalid={form.errors.date ? true : undefined}
                        aria-describedby={
                            form.errors.date ? 'walk-in-date-error' : undefined
                        }
                        className={inputClass}
                    />
                    {form.errors.date && (
                        <p
                            id="walk-in-date-error"
                            role="alert"
                            className="mt-1 text-sm text-error"
                        >
                            {form.errors.date}
                        </p>
                    )}
                </div>

                <div>
                    <label
                        htmlFor="walk-in-time"
                        className="block text-sm font-medium text-ink"
                    >
                        Time
                    </label>
                    <select
                        id="walk-in-time"
                        value={form.data.time}
                        onChange={(event) =>
                            form.setData('time', event.target.value)
                        }
                        aria-invalid={form.errors.time ? true : undefined}
                        aria-describedby={
                            form.errors.time ? 'walk-in-time-error' : undefined
                        }
                        className={inputClass}
                    >
                        {slotTimes.map((time) => (
                            <option key={time} value={time}>
                                {formatTime(time)}
                            </option>
                        ))}
                    </select>
                    {form.errors.time && (
                        <p
                            id="walk-in-time-error"
                            role="alert"
                            className="mt-1 text-sm text-error"
                        >
                            {form.errors.time}
                        </p>
                    )}
                </div>
            </div>

            {generalErrors.length > 0 && (
                <div
                    role="alert"
                    className="rounded-md border border-error bg-error-bg px-4 py-3 text-sm text-error"
                >
                    <p className="font-semibold">
                        This slot could not be booked.
                    </p>
                    <ul className="mt-1 list-disc pl-5">
                        {generalErrors.map(([field, message]) => (
                            <li key={field}>
                                {typeof message === 'string'
                                    ? message
                                    : `${field} is invalid.`}
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            <div className="flex justify-end gap-3 pt-2">
                <button
                    type="button"
                    onClick={onCancel}
                    className="rounded-md border border-line px-4 py-2 text-sm font-semibold text-primary hover:bg-tint-1"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    disabled={form.processing}
                    className="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-card hover:bg-dark disabled:opacity-60"
                >
                    {form.processing ? 'Recording…' : 'Confirm walk-in'}
                </button>
            </div>
        </form>
    );
}
