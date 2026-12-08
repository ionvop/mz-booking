import { FormEvent, useRef, useState } from 'react';
import { useForm } from '@inertiajs/react';

import { store } from '@/actions/App/Http/Controllers/BookingController';
import CopyButton from '@/components/ui/CopyButton';
import { Icon } from '@/components/ui/icons';
import { formatCurrency, formatTime } from '@/lib/booking';
import type { Slot, Sport } from '@/types';

// Public payee details from the reference configuration. SRS Q2 flags that the
// QR image depicts InstaPay — confirm these details before launch.
const PAYEE_NAME = 'Sheryl Zaldivar';
const PAYEE_NUMBER = '09682006775';
const MAX_RECEIPT_BYTES = 5 * 1024 * 1024;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'application/pdf'];

type PaymentStepProps = {
    sport: Sport;
    date: string;
    slots: readonly Slot[];
    rate: number;
    hasPendingSlot: boolean;
    onConflict: (message: string) => void;
    onBack: () => void;
};

export default function PaymentStep({
    sport,
    date,
    slots,
    rate,
    hasPendingSlot,
    onConflict,
    onBack,
}: PaymentStepProps) {
    const [receiptName, setReceiptName] = useState<string | null>(null);
    const [receiptError, setReceiptError] = useState<string | null>(null);
    const fileInputRef = useRef<HTMLInputElement>(null);
    const total = rate * slots.length;

    const form = useForm({
        sport,
        booking_date: date,
        slots: slots.map((slot) => ({ court: slot.court, time: slot.time })),
        receipt: null as File | null,
    });

    function handleReceiptChange(file: File | null): void {
        setReceiptError(null);

        if (file === null) {
            setReceiptName(null);
            form.setData('receipt', null);
            return;
        }

        if (!ACCEPTED_TYPES.includes(file.type)) {
            setReceiptError('The receipt must be a JPG, PNG, or PDF file.');
            form.setData('receipt', null);
            setReceiptName(null);
            if (fileInputRef.current) {
                fileInputRef.current.value = '';
            }
            return;
        }

        if (file.size > MAX_RECEIPT_BYTES) {
            setReceiptError('The receipt may not be larger than 5 MB.');
            form.setData('receipt', null);
            setReceiptName(null);
            if (fileInputRef.current) {
                fileInputRef.current.value = '';
            }
            return;
        }

        setReceiptName(file.name);
        form.setData('receipt', file);
    }

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (form.data.receipt === null) {
            setReceiptError('Please upload your payment receipt.');
            return;
        }

        form.submit(store(), {
            onError: (errors) => {
                const conflict = errors.slots;

                if (typeof conflict === 'string') {
                    onConflict(conflict);
                }
            },
        });
    }

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="font-display text-xl font-semibold text-ink">
                        Pay with GCash
                    </h2>
                    <p className="mt-1 text-sm text-muted">
                        Scan the QR code or send the exact amount below, then
                        upload your receipt.
                    </p>
                </div>
                <button
                    type="button"
                    onClick={onBack}
                    className="rounded-md border border-line px-3 py-1.5 text-sm font-semibold text-primary hover:bg-tint-1"
                >
                    ← Edit selection
                </button>
            </div>

            <form onSubmit={submit} className="space-y-6">
                {hasPendingSlot && (
                    <div
                        role="status"
                        className="rounded-md border border-warning bg-warning-bg px-4 py-3 text-sm text-warning"
                    >
                        One or more selected slots have a pending booking. If
                        that booking is confirmed, your booking may be
                        rescheduled.
                    </div>
                )}

                <section className="grid gap-6 rounded-card border border-line bg-card p-5 shadow-sm sm:grid-cols-[200px_1fr]">
                    <div className="text-center">
                        <img
                            src="/images/gcash-qr-code.jpg"
                            alt="GCash payment QR code"
                            className="mx-auto h-48 w-48 rounded-md border border-line object-contain"
                        />
                        <p className="mt-2 text-xs text-muted">Scan to pay</p>
                    </div>

                    <div className="space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-md bg-tint-1 px-3 py-2">
                            <div>
                                <p className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                                    Payee name
                                </p>
                                <p className="font-semibold text-ink">
                                    {PAYEE_NAME}
                                </p>
                            </div>
                            <CopyButton value={PAYEE_NAME} label="Copy name" />
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-md bg-tint-1 px-3 py-2">
                            <div>
                                <p className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                                    Payee number
                                </p>
                                <p className="font-semibold text-ink">
                                    {PAYEE_NUMBER}
                                </p>
                            </div>
                            <CopyButton
                                value={PAYEE_NUMBER}
                                label="Copy number"
                            />
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-md border border-primary bg-tint-2 px-3 py-2">
                            <div>
                                <p className="text-[10px] font-semibold tracking-widest text-dark uppercase">
                                    Exact amount
                                </p>
                                <p className="font-display text-lg font-semibold text-primary">
                                    {formatCurrency(total)}
                                </p>
                            </div>
                            <CopyButton
                                value={String(total)}
                                label="Copy amount"
                            />
                        </div>
                        <p className="text-xs text-muted">
                            Confirm the payee details before sending. The QR
                            image may depict InstaPay.
                        </p>
                    </div>
                </section>

                <div className="rounded-md border border-line bg-tint-1 px-4 py-3 text-sm text-dark">
                    <p className="font-semibold">Payment verification</p>
                    <p className="mt-1 text-muted">
                        Your booking starts as Pending. The club will verify
                        your GCash payment and uploaded receipt before
                        confirming it.
                    </p>
                </div>

                <section aria-labelledby="receipt-heading">
                    <h3
                        id="receipt-heading"
                        className="text-sm font-semibold text-ink"
                    >
                        Upload payment receipt
                    </h3>
                    <label
                        htmlFor="receipt"
                        className="mt-2 flex cursor-pointer flex-col items-center justify-center gap-2 rounded-card border-2 border-dashed border-line bg-card px-4 py-8 text-center hover:border-primary"
                    >
                        <Icon name="file" className="h-8 w-8 text-primary" />
                        <span className="text-sm font-semibold text-ink">
                            {receiptName ?? 'Choose an image or PDF'}
                        </span>
                        <span className="text-xs text-muted">
                            Accepted: JPG, PNG, or PDF · Max 5 MB
                        </span>
                        <input
                            id="receipt"
                            ref={fileInputRef}
                            type="file"
                            accept="image/jpeg,image/png,application/pdf"
                            className="sr-only"
                            onChange={(event) =>
                                handleReceiptChange(
                                    event.target.files?.[0] ?? null,
                                )
                            }
                        />
                    </label>
                    {(receiptError || form.errors.receipt) && (
                        <p role="alert" className="mt-2 text-sm text-error">
                            {receiptError ?? form.errors.receipt}
                        </p>
                    )}
                </section>

                {Object.entries(form.errors).filter(
                    ([field]) => field !== 'receipt' && field !== 'slots',
                ).length > 0 && (
                    <div
                        role="alert"
                        className="rounded-md border border-error bg-error-bg px-4 py-3 text-sm text-error"
                    >
                        <p className="font-semibold">
                            Please review your booking details.
                        </p>
                        <ul className="mt-1 list-disc pl-5">
                            {Object.entries(form.errors)
                                .filter(
                                    ([field]) =>
                                        field !== 'receipt' &&
                                        field !== 'slots',
                                )
                                .map(([field, message]) => (
                                    <li key={field}>
                                        {typeof message === 'string'
                                            ? message
                                            : `${field} is invalid.`}
                                    </li>
                                ))}
                        </ul>
                    </div>
                )}

                <section
                    aria-label="Total summary"
                    className="rounded-card border border-line bg-card p-5"
                >
                    <div className="flex justify-between text-sm">
                        <span className="text-muted">Sport</span>
                        <span className="font-medium text-ink">{sport}</span>
                    </div>
                    <div className="mt-2 flex justify-between text-sm">
                        <span className="text-muted">Date</span>
                        <span className="font-medium text-ink">{date}</span>
                    </div>
                    <div className="mt-2 flex justify-between text-sm">
                        <span className="text-muted">
                            Slots ({slots.length})
                        </span>
                        <span className="text-right font-medium text-ink">
                            {slots
                                .map(
                                    (slot) =>
                                        `${slot.court} · ${formatTime(slot.time)}`,
                                )
                                .join(', ')}
                        </span>
                    </div>
                    <div className="mt-3 flex justify-between border-t border-line pt-3">
                        <span className="font-semibold text-ink">
                            Total due
                        </span>
                        <span className="font-display text-xl font-semibold text-primary">
                            {formatCurrency(total)}
                        </span>
                    </div>
                </section>

                <button
                    type="submit"
                    disabled={form.processing}
                    className="w-full rounded-md bg-primary px-4 py-3 text-sm font-semibold text-card hover:bg-dark disabled:opacity-60"
                >
                    {form.processing ? 'Submitting…' : 'Submit booking request'}
                </button>
            </form>
        </div>
    );
}
