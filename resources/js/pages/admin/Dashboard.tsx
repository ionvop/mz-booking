import { Head, setLayoutProps } from '@inertiajs/react';

import AppShell from '@/components/AppShell';

export default function Dashboard() {
    setLayoutProps({ title: 'Admin Dashboard' });

    return (
        <>
            <Head title="Admin dashboard" />
            <div className="rounded-card bg-card p-8 shadow-sm">
                <h2 className="font-display text-2xl font-semibold text-ink">
                    Admin dashboard
                </h2>
                <p className="mt-3 text-muted">Admin tools are coming soon.</p>
            </div>
        </>
    );
}

Dashboard.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
