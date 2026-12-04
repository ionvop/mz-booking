import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { store } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import { create as registerShow } from '@/actions/App/Http/Controllers/Auth/RegisteredUserController';

export default function Login() {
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

                    <form className="mt-6 space-y-4" onSubmit={submit}>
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
