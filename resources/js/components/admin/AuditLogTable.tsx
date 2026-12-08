import { router } from '@inertiajs/react';
import { useState } from 'react';

import EmptyState from '@/components/ui/EmptyState';
import Modal from '@/components/ui/Modal';
import Pagination from '@/components/ui/Pagination';
import { index as auditIndex } from '@/routes/admin/audit-logs';
import type { AuditAction, AuditLog, Paginated } from '@/types';

export type AuditLogListItem = AuditLog;

type FilterOption = {
    value: string;
    label: string;
};

type ActorOption = {
    id: number;
    username: string;
    full_name: string | null;
};

type AuditFilters = {
    action: string;
    actor: string;
    from: string;
    to: string;
};

type Props = {
    logs: Paginated<AuditLogListItem>;
    actions: FilterOption[];
    actors: ActorOption[];
    filters: AuditFilters;
};

const inputClass =
    'mt-1 w-full rounded-md border border-line bg-card px-3 py-2 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';

function formatDateTime(isoDate: string | null): string {
    if (!isoDate) {
        return '—';
    }

    return new Date(isoDate).toLocaleString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function actorName(log: AuditLogListItem): string {
    return (
        log.actor?.full_name ??
        log.actor?.username ??
        log.actor_name ??
        'System'
    );
}

function actionBadgeClass(action: AuditAction): string {
    if (action.startsWith('Product') || action === 'SettingsUpdated') {
        return 'bg-sky-50 text-sky-700';
    }

    if (action.startsWith('Sale')) {
        return 'bg-violet-50 text-violet-700';
    }

    if (action === 'UserRoleChanged') {
        return 'bg-amber-50 text-amber-700';
    }

    return 'bg-emerald-50 text-emerald-700';
}

function DetailValues({ values }: { values: Record<string, unknown> | null }) {
    if (values === null || Object.keys(values).length === 0) {
        return <p className="text-sm text-muted">No values recorded.</p>;
    }

    return (
        <dl className="divide-y divide-line rounded-md border border-line">
            {Object.entries(values).map(([key, value]) => (
                <div
                    key={key}
                    className="grid gap-1 px-3 py-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]"
                >
                    <dt className="text-xs font-medium text-muted">{key}</dt>
                    <dd className="break-words text-sm text-ink">
                        {typeof value === 'object' && value !== null
                            ? JSON.stringify(value)
                            : String(value ?? '—')}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

export default function AuditLogTable({
    logs,
    actions,
    actors,
    filters,
}: Props) {
    const [selectedLog, setSelectedLog] =
        useState<AuditLogListItem | null>(null);

    function applyFilters(next: Partial<AuditFilters>): void {
        const query = { ...filters, ...next };

        router.get(
            auditIndex.url({
                query: {
                    action: query.action || undefined,
                    actor: query.actor || undefined,
                    from: query.from || undefined,
                    to: query.to || undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    const hasFilters =
        filters.action !== '' ||
        filters.actor !== '' ||
        filters.from !== '' ||
        filters.to !== '';

    return (
        <>
            <section className="rounded-card border border-line bg-card p-5 shadow-sm">
                <div className="flex flex-wrap items-end gap-3">
                    <div className="min-w-40 flex-1">
                        <label
                            htmlFor="audit-action"
                            className="block text-xs font-medium text-muted"
                        >
                            Action
                        </label>
                        <select
                            id="audit-action"
                            value={filters.action}
                            onChange={(event) =>
                                applyFilters({ action: event.target.value })
                            }
                            className={inputClass}
                        >
                            <option value="">All actions</option>
                            {actions.map((option) => (
                                <option
                                    key={option.value}
                                    value={option.value}
                                >
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="min-w-40 flex-1">
                        <label
                            htmlFor="audit-actor"
                            className="block text-xs font-medium text-muted"
                        >
                            Actor
                        </label>
                        <select
                            id="audit-actor"
                            value={filters.actor}
                            onChange={(event) =>
                                applyFilters({ actor: event.target.value })
                            }
                            className={inputClass}
                        >
                            <option value="">All staff</option>
                            {actors.map((actor) => (
                                <option
                                    key={actor.id}
                                    value={String(actor.id)}
                                >
                                    {actor.full_name ?? actor.username}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label
                            htmlFor="audit-from"
                            className="block text-xs font-medium text-muted"
                        >
                            From
                        </label>
                        <input
                            id="audit-from"
                            type="date"
                            value={filters.from}
                            max={filters.to || undefined}
                            onChange={(event) =>
                                applyFilters({ from: event.target.value })
                            }
                            className={inputClass}
                        />
                    </div>
                    <div>
                        <label
                            htmlFor="audit-to"
                            className="block text-xs font-medium text-muted"
                        >
                            To
                        </label>
                        <input
                            id="audit-to"
                            type="date"
                            value={filters.to}
                            min={filters.from || undefined}
                            onChange={(event) =>
                                applyFilters({ to: event.target.value })
                            }
                            className={inputClass}
                        />
                    </div>
                    {hasFilters && (
                        <button
                            type="button"
                            onClick={() =>
                                applyFilters({
                                    action: '',
                                    actor: '',
                                    from: '',
                                    to: '',
                                })
                            }
                            className="rounded-md border border-line px-3 py-2 text-sm font-medium text-ink hover:bg-primary/5"
                        >
                            Clear
                        </button>
                    )}
                </div>

                {logs.data.length === 0 ? (
                    <div className="mt-5">
                        <EmptyState
                            title="No audit records"
                            description="No admin or staff actions match the selected filters."
                        />
                    </div>
                ) : (
                    <div className="mt-5 overflow-x-auto rounded-md border border-line">
                        <table className="w-full min-w-[720px] text-left text-sm">
                            <thead className="bg-primary/5 text-xs font-semibold tracking-wide text-muted uppercase">
                                <tr>
                                    <th className="px-4 py-3">Timestamp</th>
                                    <th className="px-4 py-3">Action</th>
                                    <th className="px-4 py-3">Actor</th>
                                    <th className="px-4 py-3">Subject</th>
                                    <th className="px-4 py-3">IP address</th>
                                    <th className="px-4 py-3 text-right">
                                        Details
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-line">
                                {logs.data.map((log) => (
                                    <tr
                                        key={log.id}
                                        className="hover:bg-tint-1/60"
                                    >
                                        <td className="whitespace-nowrap px-4 py-3 text-muted">
                                            {formatDateTime(log.created_at)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${actionBadgeClass(log.action)}`}
                                            >
                                                {log.action_label}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-ink">
                                            {actorName(log)}
                                        </td>
                                        <td className="px-4 py-3 text-muted">
                                            {log.subject_type
                                                ? `${log.subject_type} #${log.subject_id}`
                                                : '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3 text-muted">
                                            {log.ip_address ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setSelectedLog(log)
                                                }
                                                className="rounded-md px-2 py-1 text-xs font-semibold text-primary hover:bg-tint-2"
                                            >
                                                View
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <Pagination
                    meta={logs}
                    urlForPage={(page) =>
                        auditIndex.url({
                            query: {
                                action: filters.action || undefined,
                                actor: filters.actor || undefined,
                                from: filters.from || undefined,
                                to: filters.to || undefined,
                                audit_page: page,
                            },
                        })
                    }
                />
            </section>

            <Modal
                open={selectedLog !== null}
                onClose={() => setSelectedLog(null)}
                title={selectedLog?.action_label ?? 'Audit record'}
                description={
                    selectedLog
                        ? `${formatDateTime(selectedLog.created_at)} · ${actorName(selectedLog)}`
                        : undefined
                }
                className="max-w-[720px]"
            >
                {selectedLog && (
                    <div className="space-y-5">
                        <div className="grid gap-3 rounded-md bg-page/60 p-4 text-sm sm:grid-cols-2">
                            <div>
                                <p className="text-xs text-muted">Subject</p>
                                <p className="font-medium text-ink">
                                    {selectedLog.subject_type
                                        ? `${selectedLog.subject_type} #${selectedLog.subject_id}`
                                        : '—'}
                                </p>
                            </div>
                            <div>
                                <p className="text-xs text-muted">IP address</p>
                                <p className="font-medium text-ink">
                                    {selectedLog.ip_address ?? '—'}
                                </p>
                            </div>
                            <div className="sm:col-span-2">
                                <p className="text-xs text-muted">User agent</p>
                                <p className="break-words font-medium text-ink">
                                    {selectedLog.user_agent ?? '—'}
                                </p>
                            </div>
                            {selectedLog.reason && (
                                <div className="sm:col-span-2">
                                    <p className="text-xs text-muted">Reason</p>
                                    <p className="font-medium text-ink">
                                        {selectedLog.reason}
                                    </p>
                                </div>
                            )}
                        </div>

                        <div>
                            <h3 className="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">
                                Before
                            </h3>
                            <DetailValues values={selectedLog.before} />
                        </div>

                        <div>
                            <h3 className="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">
                                After
                            </h3>
                            <DetailValues values={selectedLog.after} />
                        </div>
                    </div>
                )}
            </Modal>
        </>
    );
}
