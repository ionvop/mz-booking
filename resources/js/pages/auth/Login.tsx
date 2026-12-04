import { Head, useForm, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';

import { store } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import { create as registerShow } from '@/actions/App/Http/Controllers/Auth/RegisteredUserController';
import { redirect as googleRedirect } from '@/routes/google';

export default function Login() {
    const googleError = usePage().props.errors.google;

    const form = useForm({
        username: '',
        password: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.submit(store());
    }

    return (
        <>
            <Head title="Log in" />
            <main className="flex min-h-screen items-center justify-center bg-page px-4 py-12">
                <div className="w-full max-w-[430px] rounded-card bg-card p-8 shadow-sm">
                    <h1 className="font-display text-2xl font-semibold text-ink">
                        Log in to MZ Racquet Zone
                    </h1>
                    <p className="mt-2 text-sm text-muted">
                        Enter your username and password to continue.
                    </p>

                    {googleError && (
                        <p
                            className="mt-4 rounded-md border border-error bg-error/10 px-3 py-2 text-sm text-error"
                            role="alert"
                        >
                            {googleError}
                        </p>
                    )}

                    <a
                        href={googleRedirect.url()}
                        className="mt-6 flex w-full items-center justify-center gap-3 rounded-md border border-line bg-card px-4 py-2 text-sm font-semibold text-ink hover:bg-page"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                            className="h-5 w-5"
                        >
                            <path
                                fill="#4285F4"
                                d="M21.35 12.27c0-.72-.06-1.42-.18-2.09H12v3.96h5.24a4.48 4.48 0 0 1-1.94 2.94v2.45h3.14c1.84-1.7 2.91-4.2 2.91-7.26Z"
                            />
                            <path
                                fill="#34A853"
                                d="M12 21.67c2.64 0 4.85-.87 6.46-2.36l-3.14-2.45c-.87.58-1.98.92-3.32.92-2.55 0-4.71-1.72-5.49-4.04H3.27v2.53A9.75 9.75 0 0 0 12 21.67Z"
                            />
                            <path
                                fill="#FBBC05"
                                d="M6.51 13.74A5.86 5.86 0 0 1 6.2 12c0-.61.11-1.2.31-1.74V7.73H3.27A9.75 9.75 0 0 0 2.25 12c0 1.57.38 3.05 1.02 4.27l3.24-2.53Z"
                            />
                            <path
                                fill="#EA4335"
                                d="M12 6.22c1.44 0 2.73.5 3.75 1.48l2.81-2.81C16.85 3.21 14.64 2.33 12 2.33a9.75 9.75 0 0 0-8.73 5.4l3.24 2.53c.78-2.32 2.94-4.04 5.49-4.04Z"
                            />
                        </svg>
                        Continue with Google
                    </a>

                    <div className="my-6 flex items-center gap-3">
                        <span className="h-px flex-1 bg-line" />
                        <span className="text-xs text-muted">or</span>
                        <span className="h-px flex-1 bg-line" />
                    </div>

                    <form className="space-y-4" onSubmit={submit}>
                        <div>
                            <label
                                htmlFor="username"
                                className="block text-sm font-medium text-ink"
                            >
                                Username
                            </label>
                            <input
                                id="username"
                                name="username"
                                autoComplete="username"
                                value={form.data.username}
                                onChange={(event) =>
                                    form.setData('username', event.target.value)
                                }
                                className="mt-1 w-full rounded-md border border-line px-3 py-2 text-sm text-ink"
                            />
                            {form.errors.username && (
                                <p
                                    className="mt-1 text-sm text-error"
                                    role="alert"
                                >
                                    {form.errors.username}
                                </p>
                            )}
                        </div>

                        <div>
                            <label
                                htmlFor="password"
                                className="block text-sm font-medium text-ink"
                            >
                                Password
                            </label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="current-password"
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                                className="mt-1 w-full rounded-md border border-line px-3 py-2 text-sm text-ink"
                            />
                            {form.errors.password && (
                                <p
                                    className="mt-1 text-sm text-error"
                                    role="alert"
                                >
                                    {form.errors.password}
                                </p>
                            )}
                        </div>

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="w-full rounded-md bg-primary px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                        >
                            Log in
                        </button>
                    </form>

                    <p className="mt-6 text-center text-sm text-muted">
                        No account yet?{' '}
                        <a
                            href={registerShow.url()}
                            className="text-primary underline"
                        >
                            Create one
                        </a>
                    </p>
                </div>
            </main>
        </>
    );
}
