import { router } from '@inertiajs/react';
import { useState } from 'react';

import EmptyState from '@/components/ui/EmptyState';
import Modal from '@/components/ui/Modal';
import Pagination from '@/components/ui/Pagination';
import { formatCurrency } from '@/lib/booking';
import { index as posIndex } from '@/routes/pos';
import { destroy as destroySale } from '@/routes/pos/sales';
import type { Paginated, PaymentMethod, PosSale } from '@/types';

type Props = {
    sales: Paginated<PosSale>;
    salesTotal: number;
    date: string | null;
    isAdmin: boolean;
};

const inputClass =
    'mt-1 w-full rounded-md border border-line bg-card px-3 py-2 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';

function formatSaleTime(isoDate: string | null): string {
    if (!isoDate) {
        return '—';
    }

    return new Date(isoDate).toLocaleTimeString('en-PH', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

function paymentBadgeClass(method: PaymentMethod): string {
    return method === 'Cash'
        ? 'bg-emerald-50 text-emerald-700'
        : method === 'GCash'
          ? 'bg-sky-50 text-sky-700'
          : 'bg-violet-50 text-violet-700';
}

export default function SalesHistory({
    sales,
    salesTotal,
    date,
    isAdmin,
}: Props) {
    const [reversingSale, setReversingSale] = useState<PosSale | null>(null);
    const [processing, setProcessing] = useState(false);
    const [actionError, setActionError] = useState<string | null>(null);

    function applyDateFilter(value: string): void {
        const query = value
            ? {
                  date: value,
                  timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
              }
            : {};

        router.get(
            posIndex.url({ query }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    function confirmReverse(): void {
        if (reversingSale === null || processing) {
            return;
        }

        setProcessing(true);
        setActionError(null);

        router.delete(destroySale.url(reversingSale.id), {
            preserveScroll: true,
            onSuccess: () => {
                setReversingSale(null);
                router.reload({ only: ['sales', 'sales_total'] });
            },
            onError: () => setActionError('The sale could not be reversed.'),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <section className="rounded-card border border-line bg-card p-5 shadow-sm">
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="text-[10px] font-semibold tracking-widest text-primary uppercase">
                        Transactions
                    </p>
                    <h2 className="font-display text-xl font-semibold text-ink">
                        Sales history
                    </h2>
                    <p className="mt-1 text-sm text-muted">
                        {date ? `Showing ${date} · ` : 'Showing all dates · '}
                        <span className="font-semibold text-ink">
                            {formatCurrency(salesTotal)}
                        </span>{' '}
                        total
                    </p>
                </div>

                <div className="flex items-end gap-2">
                    <div>
                        <label
                            htmlFor="sales-date"
                            className="block text-xs font-medium text-muted"
                        >
                            Filter by date
                        </label>
                        <input
                            id="sales-date"
                            type="date"
                            value={date ?? ''}
                            onChange={(event) =>
                                applyDateFilter(event.target.value)
                            }
                            className={inputClass}
                        />
                    </div>
                    {date && (
                        <button
                            type="button"
                            onClick={() => applyDateFilter('')}
                            className="rounded-md border border-line px-3 py-2 text-sm font-medium text-ink hover:bg-primary/5"
                        >
                            Clear
                        </button>
                    )}
                </div>
            </div>

            {sales.data.length === 0 ? (
                <EmptyState
                    className="mt-4"
                    title="No sales found"
                    description={
                        date
                            ? 'No sales were recorded on the selected date.'
                            : 'No sales recorded yet.'
                    }
                />
            ) : (
                <div className="mt-4 overflow-x-auto rounded-md border border-line">
                    <table className="w-full min-w-[820px] text-left text-sm">
                        <thead className="bg-primary/5 text-xs font-semibold tracking-wide text-muted uppercase">
                            <tr>
                                <th className="px-3 py-2">Time</th>
                                <th className="px-3 py-2">Sale ID</th>
                                <th className="px-3 py-2">Customer</th>
                                <th className="px-3 py-2">Payment</th>
                                <th className="px-3 py-2">Items</th>
                                <th className="px-3 py-2 text-right">Total</th>
                                <th className="px-3 py-2">Staff</th>
                                {isAdmin && (
                                    <th className="px-3 py-2 text-right">
                                        Action
                                    </th>
                                )}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {sales.data.map((sale) => (
                                <tr key={sale.id} className="text-ink">
                                    <td className="px-3 py-2 whitespace-nowrap">
                                        {formatSaleTime(sale.created_at)}
                                    </td>
                                    <td className="px-3 py-2 font-semibold">
                                        #{sale.id}
                                    </td>
                                    <td className="px-3 py-2">
                                        {sale.customer_name ?? 'Walk-in'}
                                    </td>
                                    <td className="px-3 py-2">
                                        <span
                                            className={`rounded-full px-2 py-0.5 text-xs font-semibold ${paymentBadgeClass(sale.payment_method)}`}
                                        >
                                            {sale.payment_method}
                                        </span>
                                    </td>
                                    <td className="px-3 py-2">
                                        {sale.item_count}
                                    </td>
                                    <td className="px-3 py-2 text-right font-semibold whitespace-nowrap">
                                        {formatCurrency(sale.total)}
                                    </td>
                                    <td className="px-3 py-2">
                                        {sale.staff?.full_name ?? '—'}
                                    </td>
                                    {isAdmin && (
                                        <td className="px-3 py-2 text-right">
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setActionError(null);
                                                    setReversingSale(sale);
                                                }}
                                                className="rounded-md border border-error/30 px-2.5 py-1 text-xs font-semibold text-error hover:bg-error-bg"
                                            >
                                                Reverse
                                            </button>
                                        </td>
                                    )}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <Pagination
                meta={sales}
                urlForPage={(page) =>
                    posIndex.url({
                        query: {
                            date: date || undefined,
                            timezone:
                                Intl.DateTimeFormat().resolvedOptions()
                                    .timeZone,
                            sales_page: page,
                        },
                    })
                }
            />

            <Modal
                open={reversingSale !== null}
                onClose={() => setReversingSale(null)}
                title="Reverse sale"
                description="This permanently removes the sale and its line items from history and totals."
                footer={
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setReversingSale(null)}
                            className="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink hover:bg-primary/5"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            onClick={confirmReverse}
                            disabled={processing}
                            className="rounded-md bg-error px-4 py-2 text-sm font-semibold text-white hover:bg-error/90 disabled:opacity-60"
                        >
                            {processing ? 'Reversing…' : 'Reverse sale'}
                        </button>
                    </div>
                }
            >
                <p className="text-sm text-ink">
                    Reverse sale #{reversingSale?.id} for{' '}
                    {reversingSale ? formatCurrency(reversingSale.total) : '—'}?
                    This action cannot be undone.
                </p>
                {actionError && (
                    <p role="alert" className="mt-3 text-sm text-error">
                        {actionError}
                    </p>
                )}
            </Modal>
        </section>
    );
}
