import { Head, Link } from '@inertiajs/react';

import { destroy as logout } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';

export default function Create() {
    return (
        <>
            <Head title="Book a court" />
            <main className="flex min-h-screen flex-col items-center justify-center bg-page px-4 py-12 text-center">
                <h1 className="font-display text-3xl font-semibold text-ink">
                    Book a court
                </h1>
                <p className="mt-3 text-muted">
                    The booking wizard is coming soon.
                </p>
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
