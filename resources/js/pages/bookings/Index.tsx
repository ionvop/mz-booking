import { Head, setLayoutProps } from '@inertiajs/react';

import AppShell from '@/components/AppShell';

export default function Index() {
    setLayoutProps({ title: 'My Bookings' });

    return (
        <>
            <Head title="My bookings" />
            <div className="rounded-card bg-card p-8 shadow-sm">
                <h2 className="font-display text-2xl font-semibold text-ink">
                    My bookings
                </h2>
                <p className="mt-3 text-muted">
                    Your bookings will appear here.
                </p>
            </div>
        </>
    );
}

Index.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
