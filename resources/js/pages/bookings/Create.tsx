import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Head, setLayoutProps, useHttp } from '@inertiajs/react';

import { show as availabilityShow } from '@/routes/availability';
import AppShell from '@/components/AppShell';
import AvailabilityGrid from '@/components/booking/AvailabilityGrid';
import BookingSummary from '@/components/booking/BookingSummary';
import PaymentStep from '@/components/booking/PaymentStep';
import SportDateStep from '@/components/booking/SportDateStep';
import ProgressDots from '@/components/ui/ProgressDots';
import type { AvailabilityCell, Slot, Sport } from '@/types';

const STEPS = ['Sport & Date', 'Court & Time', 'Payment'] as const;

type AvailabilityResponse = {
    cells: AvailabilityCell[];
};

type CreateProps = {
    rates: Record<Sport, number>;
};

export default function Create({ rates: initialRates }: CreateProps) {
    setLayoutProps({ title: 'Book a Court' });

    const [step, setStep] = useState(1);
    const [sport, setSport] = useState<Sport | null>(null);
    const [date, setDate] = useState('');
    const [selectedSlots, setSelectedSlots] = useState<Slot[]>([]);
    const [cells, setCells] = useState<AvailabilityCell[]>([]);
    const [rates, setRates] =
        useState<Record<Sport, number>>(initialRates);
    const [availabilityError, setAvailabilityError] = useState<string | null>(
        null,
    );
    const [conflictMessage, setConflictMessage] = useState<string | null>(null);

    const availability = useHttp<Record<string, never>, AvailabilityResponse>(
        {},
    );
    const availabilityRef = useRef(availability);

    useEffect(() => {
        availabilityRef.current = availability;
    }, [availability]);

    const fetchAvailability = useCallback(() => {
        if (sport === null || date === '') {
            setCells([]);
            return;
        }

        void availabilityRef.current.get(
            availabilityShow.url(sport, { query: { date } }),
            {
                onSuccess: (response) => {
                    const received = response.cells;

                    if (!Array.isArray(received)) {
                        setAvailabilityError(
                            'The availability response was unexpected. Please try again.',
                        );
                        return;
                    }

                    setCells(received);
                    setAvailabilityError(null);

                    const firstCell = received[0];

                    if (firstCell !== undefined) {
                        setRates((current) => ({
                            ...current,
                            [sport]: Number(firstCell.rate),
                        }));
                    }
                },
                onError: () => {
                    setAvailabilityError(
                        'Availability could not be loaded. Please try again.',
                    );
                },
            },
        );
    }, [date, sport]);

    useEffect(() => {
        fetchAvailability();
    }, [fetchAvailability]);

    const rate = sport === null ? 0 : rates[sport];
    const availableCount = useMemo(
        () => cells.filter((cell) => cell.state === 'Available').length,
        [cells],
    );
    const hasPendingSlot = useMemo(() => {
        const states = new Map(
            cells.map((cell) => [`${cell.court}|${cell.time}`, cell.state]),
        );
        return selectedSlots.some(
            (slot) => states.get(`${slot.court}|${slot.time}`) === 'Pending',
        );
    }, [cells, selectedSlots]);

    function handleSportChange(nextSport: Sport): void {
        if (nextSport === sport) {
            return;
        }

        setSport(nextSport);
        setSelectedSlots([]);
        setConflictMessage(null);
    }

    function handleDateChange(nextDate: string): void {
        if (nextDate === date) {
            return;
        }

        setDate(nextDate);
        setSelectedSlots([]);
        setConflictMessage(null);
    }

    function handleToggleSlot(slot: Slot): void {
        setConflictMessage(null);
        setSelectedSlots((current) => {
            const key = `${slot.court}|${slot.time}`;
            const exists = current.some(
                (entry) => `${entry.court}|${entry.time}` === key,
            );

            return exists
                ? current.filter(
                      (entry) => `${entry.court}|${entry.time}` !== key,
                  )
                : [...current, slot];
        });
    }

    function handleConflict(message: string): void {
        setConflictMessage(message);
        setSelectedSlots([]);
        setStep(2);
        fetchAvailability();
    }

    return (
        <>
            <Head title="Book a court" />

            <div className="space-y-6 max-[650px]:pb-28">
                <div>
                    <p className="text-[10px] font-semibold tracking-widest text-primary uppercase">
                        Member booking
                    </p>
                    <h1 className="mt-1 font-display text-2xl font-semibold text-ink sm:text-3xl">
                        Book a court
                    </h1>
                    <p className="mt-2 text-sm text-muted">
                        Choose your sport, pick your slots, then pay with GCash.
                    </p>
                </div>

                <ProgressDots steps={STEPS} current={step} />

                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                    <div className="min-w-0 rounded-card bg-card p-5 shadow-sm sm:p-6">
                        {step === 1 && (
                            <SportDateStep
                                sport={sport}
                                date={date}
                                rate={rate}
                                rates={rates}
                                availableCount={availableCount}
                                onSportChange={handleSportChange}
                                onDateChange={handleDateChange}
                            />
                        )}

                        {step === 2 && (
                            <AvailabilityGrid
                                sport={sport}
                                cells={cells}
                                selectedSlots={selectedSlots}
                                rate={rate}
                                loading={availability.processing}
                                error={availabilityError}
                                conflictMessage={conflictMessage}
                                onToggleSlot={handleToggleSlot}
                                onRetry={fetchAvailability}
                            />
                        )}

                        {step === 3 && sport !== null && (
                            <PaymentStep
                                sport={sport}
                                date={date}
                                slots={selectedSlots}
                                rate={rate}
                                hasPendingSlot={hasPendingSlot}
                                onConflict={handleConflict}
                                onBack={() => setStep(2)}
                            />
                        )}

                        <div className="mt-6 flex items-center justify-between gap-3 border-t border-line pt-5">
                            <button
                                type="button"
                                onClick={() =>
                                    setStep((current) => current - 1)
                                }
                                disabled={step === 1}
                                className="rounded-md border border-line px-4 py-2 text-sm font-semibold text-muted hover:bg-tint-1 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Back
                            </button>
                            {step < 3 && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        setStep((current) => current + 1)
                                    }
                                    disabled={
                                        (step === 1 &&
                                            (sport === null || date === '')) ||
                                        (step === 2 &&
                                            selectedSlots.length === 0)
                                    }
                                    className="rounded-md bg-primary px-5 py-2 text-sm font-semibold text-card hover:bg-dark disabled:cursor-not-allowed disabled:opacity-40"
                                >
                                    Continue
                                </button>
                            )}
                        </div>
                    </div>

                    <BookingSummary
                        sport={sport}
                        date={date}
                        slots={selectedSlots}
                        rate={rate}
                    />
                </div>
            </div>
        </>
    );
}

Create.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
