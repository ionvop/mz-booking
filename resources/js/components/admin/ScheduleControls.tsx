import type { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';

import ToggleSwitch from '@/components/ui/ToggleSwitch';
import { update as updateSettings } from '@/routes/admin/settings';
import type { Sport } from '@/types';

export type ScheduleSportOption = {
    value: Sport;
    label: string;
    courts: string[];
};

type ScheduleControlsProps = {
    sports: readonly ScheduleSportOption[];
    rates: Record<Sport, number>;
    closedCourts: Record<Sport, string[]>;
};

type SettingsForm = {
    rates: Record<Lowercase<Sport>, number>;
    closed_courts: Record<Lowercase<Sport>, string[]>;
};

const inputClass =
    'mt-1 w-full rounded-md border border-line bg-card px-3 py-2 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';

export default function ScheduleControls({
    sports,
    rates,
    closedCourts,
}: ScheduleControlsProps) {
    const form = useForm<SettingsForm>({
        rates: {
            badminton: rates.Badminton ?? 0,
            pickleball: rates.Pickleball ?? 0,
        },
        closed_courts: {
            badminton: [...(closedCourts.Badminton ?? [])],
            pickleball: [...(closedCourts.Pickleball ?? [])],
        },
    });

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        form.patch(updateSettings.url(), {
            preserveScroll: true,
        });
    }

    function setRate(sport: Sport, value: string): void {
        const key = sport.toLowerCase() as Lowercase<Sport>;

        form.setData('rates', {
            ...form.data.rates,
            [key]: value === '' ? 0 : Number(value),
        });
    }

    function toggleCourt(sport: Sport, court: string, isOpen: boolean): void {
        const key = sport.toLowerCase() as Lowercase<Sport>;
        const current = form.data.closed_courts[key] ?? [];
        const next = isOpen
            ? current.filter((entry) => entry !== court)
            : [...current, court];

        form.setData('closed_courts', {
            ...form.data.closed_courts,
            [key]: next,
        });
    }

    return (
        <form
            onSubmit={submit}
            className="space-y-6 rounded-card bg-card p-8 shadow-sm"
        >
            <div>
                <h2 className="font-display text-xl font-semibold text-ink">
                    Rates &amp; court availability
                </h2>
                <p className="mt-2 text-sm text-muted">
                    Changes apply immediately to new bookings and the
                    availability grid. Existing bookings are not affected.
                </p>
            </div>

            {sports.map((sport) => {
                const errors = form.errors as Record<
                    string,
                    string | undefined
                >;
                const key = sport.value.toLowerCase() as Lowercase<Sport>;
                const rateError = errors[`rates.${key}`];
                const courtsError = errors[`closed_courts.${key}`];

                return (
                    <div
                        key={sport.value}
                        className="space-y-4 rounded-md border border-line bg-tint-1 p-4"
                    >
                        <div className="flex flex-wrap items-end justify-between gap-4">
                            <div className="w-full max-w-xs">
                                <label
                                    htmlFor={`rate-${sport.value}`}
                                    className="block text-sm font-medium text-ink"
                                >
                                    {sport.label} hourly rate
                                </label>
                                <div className="relative mt-1">
                                    <span
                                        aria-hidden="true"
                                        className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted"
                                    >
                                        ₱
                                    </span>
                                    <input
                                        id={`rate-${sport.value}`}
                                        type="number"
                                        min="0"
                                        step="1"
                                        value={form.data.rates[key] ?? 0}
                                        onChange={(event) =>
                                            setRate(
                                                sport.value,
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={
                                            rateError ? true : undefined
                                        }
                                        aria-describedby={
                                            rateError
                                                ? `rate-${sport.value}-error`
                                                : undefined
                                        }
                                        className={`${inputClass.replace('mt-1 ', '')} pl-8`}
                                    />
                                </div>
                                {rateError && (
                                    <p
                                        id={`rate-${sport.value}-error`}
                                        role="alert"
                                        className="mt-1 text-sm text-error"
                                    >
                                        {rateError}
                                    </p>
                                )}
                            </div>
                            <p className="text-xs text-muted">
                                Per hour, per court
                            </p>
                        </div>

                        <div className="space-y-3">
                            <p className="text-sm font-medium text-ink">
                                Courts
                            </p>
                            {sport.courts.map((court) => {
                                const isClosed = (
                                    form.data.closed_courts[key] ?? []
                                ).includes(court);

                                return (
                                    <ToggleSwitch
                                        key={court}
                                        checked={!isClosed}
                                        onChange={(isOpen) =>
                                            toggleCourt(
                                                sport.value,
                                                court,
                                                isOpen,
                                            )
                                        }
                                        label={court}
                                        description={
                                            isClosed ? 'Closed' : 'Open'
                                        }
                                        disabled={form.processing}
                                    />
                                );
                            })}
                            {courtsError && (
                                <p role="alert" className="text-sm text-error">
                                    {courtsError}
                                </p>
                            )}
                        </div>
                    </div>
                );
            })}

            <div className="flex justify-end">
                <button
                    type="submit"
                    disabled={form.processing}
                    className="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-card hover:bg-dark disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {form.processing ? 'Saving…' : 'Save settings'}
                </button>
            </div>
        </form>
    );
}
