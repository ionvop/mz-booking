import { Head, setLayoutProps } from '@inertiajs/react';

import AppShell from '@/components/AppShell';

export default function Dashboard() {
    setLayoutProps({ title: 'Staff Dashboard' });

    return (
        <>
            <Head title="Staff dashboard" />
            <div className="rounded-card bg-card p-8 shadow-sm">
                <h2 className="font-display text-2xl font-semibold text-ink">
                    Staff dashboard
                </h2>
                <p className="mt-3 text-muted">Staff tools are coming soon.</p>
            </div>
        </>
    );
}

Dashboard.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
