import { Head, setLayoutProps } from '@inertiajs/react';

import AppShell from '@/components/AppShell';
import AuditLogTable from '@/components/admin/AuditLogTable';
import type { AuditLogListItem } from '@/components/admin/AuditLogTable';
import type { Paginated } from '@/types';

type FilterOption = {
    value: string;
    label: string;
};

type ActorOption = {
    id: number;
    username: string;
    full_name: string | null;
};

type Props = {
    logs: Paginated<AuditLogListItem>;
    actions: FilterOption[];
    actors: ActorOption[];
    filters: {
        action: string;
        actor: string;
        from: string;
        to: string;
    };
};

export default function Index({ logs, actions, actors, filters }: Props) {
    setLayoutProps({ title: 'Audit log' });

    return (
        <>
            <Head title="Audit log" />
            <div className="space-y-6">
                <div className="rounded-card bg-card p-8 shadow-sm">
                    <h1 className="font-display text-2xl font-semibold text-ink">
                        Audit log
                    </h1>
                    <p className="mt-2 text-sm text-muted">
                        Review bookings, catalogue, settings, and sales changes
                        made by administrators and staff.
                    </p>
                </div>

                <AuditLogTable
                    logs={logs}
                    actions={actions}
                    actors={actors}
                    filters={filters}
                />
            </div>
        </>
    );
}

Index.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
