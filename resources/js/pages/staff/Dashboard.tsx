import { Head, Link } from '@inertiajs/react';

import { destroy as logout } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';

export default function Dashboard() {
    return (
        <>
            <Head title="Staff dashboard" />
            <main className="flex min-h-screen flex-col items-center justify-center bg-page px-4 py-12 text-center">
                <h1 className="font-display text-3xl font-semibold text-ink">
                    Staff dashboard
                </h1>
                <p className="mt-3 text-muted">Staff tools are coming soon.</p>
                <Link
                    href={logout()}
                    method="post"
                    as="button"
                    className="mt-6 rounded-md border border-line px-4 py-2 text-sm text-ink"
                >
                    Log out
                </Link>
            </main>
        </>
    );
}
