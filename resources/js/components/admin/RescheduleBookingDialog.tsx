import { useCallback, useEffect, useRef, useState } from 'react';
import { router, useHttp } from '@inertiajs/react';

import type { ReservationListItem } from '@/components/admin/ReservationsTable';
import AvailabilityGrid from '@/components/booking/AvailabilityGrid';
import BookingSummary from '@/components/booking/BookingSummary';
import { todayInputValue } from '@/lib/booking';
import { reschedule as rescheduleBooking } from '@/routes/admin/bookings';
import { show as availabilityShow } from '@/routes/availability';
import type { AvailabilityCell, Slot, Sport } from '@/types';

type AvailabilityResponse = {
    cells: AvailabilityCell[];
};

type Props = {
    booking: ReservationListItem;
    rates: Record<Sport, number>;
    onClose: () => void;
    onSuccess: () => void;
};

export default function RescheduleBookingDialog({
    booking,
    rates,
    onClose,
    onSuccess,
}: Props) {
    const [date, setDate] = useState(booking.booking_date);
    const [selectedSlots, setSelectedSlots] = useState<Slot[]>([
        ...booking.slots,
    ]);
    const [cells, setCells] = useState<AvailabilityCell[]>([]);
    const [availabilityError, setAvailabilityError] = useState<string | null>(
        null,
    );
    const [conflictMessage, setConflictMessage] = useState<string | null>(null);
    const [dateError, setDateError] = useState<string | null>(null);
    const [processing, setProcessing] = useState(false);

    const availability = useHttp<Record<string, never>, AvailabilityResponse>(
        {},
    );
    const availabilityRef = useRef(availability);

    useEffect(() => {
        availabilityRef.current = availability;
    }, [availability]);

    const fetchAvailability = useCallback(() => {
        void availabilityRef.current.get(
            availabilityShow.url(booking.sport, {
                query: { date, exclude_booking: booking.id },
            }),
            {
                onSuccess: (response) => {
                    if (!Array.isArray(response.cells)) {
                        setAvailabilityError(
                            'The availability response was unexpected. Please try again.',
                        );
                        return;
                    }

                    setCells(response.cells);
                    setAvailabilityError(null);
                },
                onError: () => {
                    setAvailabilityError(
                        'Availability could not be loaded. Please try again.',
                    );
                },
            },
        );
    }, [booking.id, booking.sport, date]);

    useEffect(() => {
        fetchAvailability();
    }, [fetchAvailability]);

    function handleDateChange(nextDate: string): void {
        setDate(nextDate);
        setDateError(null);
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

    function handleSubmit(): void {
        if (processing) {
            return;
        }

        setProcessing(true);
        setDateError(null);
        setConflictMessage(null);

        router.visit(rescheduleBooking.url(booking.id), {
            method: 'patch',
            data: {
                booking_date: date,
                slots: selectedSlots.map((slot) => ({
                    court: slot.court,
                    time: slot.time,
                })),
            },
            preserveScroll: true,
            onSuccess: () => {
                onSuccess();
            },
            onError: (errors) => {
                const conflict = errors.slots;

                if (typeof conflict === 'string') {
                    setConflictMessage(conflict);
                    setSelectedSlots([]);
                    fetchAvailability();
                    return;
                }

                const message = errors.booking_date ?? errors.booking;

                setDateError(
                    typeof message === 'string'
                        ? message
                        : 'The booking could not be rescheduled.',
                );
            },
            onFinish: () => setProcessing(false),
        });
    }

    const rate = rates[booking.sport] ?? 0;

    return (
        <div className="space-y-5">
            <div>
                <label
                    htmlFor="reschedule-date"
                    className="block text-sm font-medium text-ink"
                >
                    New date
                </label>
                <input
                    id="reschedule-date"
                    type="date"
                    value={date}
                    min={todayInputValue()}
                    onChange={(event) => handleDateChange(event.target.value)}
                    aria-invalid={dateError !== null}
                    aria-describedby={
                        dateError !== null ? 'reschedule-date-error' : undefined
                    }
                    className="mt-2 w-full rounded-md border border-line bg-page px-3 py-2 text-sm text-ink outline-none focus:border-primary"
                />
                {dateError !== null && (
                    <p
                        id="reschedule-date-error"
                        role="alert"
                        className="mt-1 text-sm text-error"
                    >
                        {dateError}
                    </p>
                )}
            </div>

            <AvailabilityGrid
                sport={booking.sport}
                cells={cells}
                selectedSlots={selectedSlots}
                rate={rate}
                loading={availability.processing}
                error={availabilityError}
                conflictMessage={conflictMessage}
                onToggleSlot={handleToggleSlot}
                onRetry={fetchAvailability}
            />

            <BookingSummary
                sport={booking.sport}
                date={date}
                slots={selectedSlots}
                rate={rate}
                className="static max-[650px]:static min-[651px]:static"
            />

            <div className="flex justify-end gap-3 border-t border-line pt-4">
                <button
                    type="button"
                    onClick={onClose}
                    disabled={processing}
                    className="rounded-md border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-tint-1 disabled:opacity-60"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    onClick={handleSubmit}
                    disabled={processing || selectedSlots.length === 0}
                    className="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-card hover:bg-dark disabled:opacity-60"
                >
                    {processing ? 'Rescheduling…' : 'Reschedule booking'}
                </button>
            </div>
        </div>
    );
}
