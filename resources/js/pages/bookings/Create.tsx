import { Head, setLayoutProps } from '@inertiajs/react';

import AppShell from '@/components/AppShell';

export default function Create() {
    setLayoutProps({ title: 'Book a Court' });

    return (
        <>
            <Head title="Book a court" />
            <div className="rounded-card bg-card p-8 shadow-sm">
                <h2 className="font-display text-2xl font-semibold text-ink">
                    Book a court
                </h2>
                <p className="mt-3 text-muted">
                    The booking wizard is coming soon.
                </p>
            </div>
        </>
    );
}

Create.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
