import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { update } from '@/actions/App/Http/Controllers/Profile/PasswordController';

const inputClassName =
    'w-full rounded-md border border-line bg-card px-3 py-2.5 text-sm text-ink outline-none transition focus:border-primary focus:ring-2 focus:ring-tint-3 disabled:cursor-not-allowed disabled:bg-page';

type Props = {
    hasPassword: boolean;
};

export default function PasswordChange({ hasPassword }: Props) {
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        form.put(update.url(), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <section className="rounded-card bg-card p-5 shadow-sm sm:p-6">
            <div className="mb-5">
                <p className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                    Security
                </p>
                <h2 className="mt-1 font-display text-lg font-semibold text-ink">
                    {hasPassword ? 'Change password' : 'Set password'}
                </h2>
            </div>

            <form onSubmit={submit} className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    {hasPassword && (
                        <div className="space-y-1.5 sm:col-span-2">
                            <label
                                htmlFor="profile-current-password"
                                className="text-sm font-medium text-ink"
                            >
                                Current password
                            </label>
                            <input
                                id="profile-current-password"
                                type="password"
                                autoComplete="current-password"
                                value={form.data.current_password}
                                onChange={(event) =>
                                    form.setData(
                                        'current_password',
                                        event.target.value,
                                    )
                                }
                                aria-invalid={Boolean(
                                    form.errors.current_password,
                                )}
                                aria-describedby={
                                    form.errors.current_password
                                        ? 'profile-current-password-error'
                                        : undefined
                                }
                                disabled={form.processing}
                                className={inputClassName}
                            />
                            {form.errors.current_password && (
                                <p
                                    id="profile-current-password-error"
                                    role="alert"
                                    className="text-xs text-error"
                                >
                                    {form.errors.current_password}
                                </p>
                            )}
                        </div>
                    )}

                    <div className="space-y-1.5">
                        <label
                            htmlFor="profile-new-password"
                            className="text-sm font-medium text-ink"
                        >
                            New password
                        </label>
                        <input
                            id="profile-new-password"
                            type="password"
                            autoComplete="new-password"
                            value={form.data.password}
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.password)}
                            aria-describedby={
                                form.errors.password
                                    ? 'profile-new-password-error'
                                    : undefined
                            }
                            disabled={form.processing}
                            className={inputClassName}
                        />
                        {form.errors.password && (
                            <p
                                id="profile-new-password-error"
                                role="alert"
                                className="text-xs text-error"
                            >
                                {form.errors.password}
                            </p>
                        )}
                    </div>

                    <div className="space-y-1.5">
                        <label
                            htmlFor="profile-password-confirmation"
                            className="text-sm font-medium text-ink"
                        >
                            Confirm new password
                        </label>
                        <input
                            id="profile-password-confirmation"
                            type="password"
                            autoComplete="new-password"
                            value={form.data.password_confirmation}
                            onChange={(event) =>
                                form.setData(
                                    'password_confirmation',
                                    event.target.value,
                                )
                            }
                            aria-invalid={Boolean(
                                form.errors.password_confirmation,
                            )}
                            aria-describedby={
                                form.errors.password_confirmation
                                    ? 'profile-password-confirmation-error'
                                    : undefined
                            }
                            disabled={form.processing}
                            className={inputClassName}
                        />
                        {form.errors.password_confirmation && (
                            <p
                                id="profile-password-confirmation-error"
                                role="alert"
                                className="text-xs text-error"
                            >
                                {form.errors.password_confirmation}
                            </p>
                        )}
                    </div>
                </div>

                {form.recentlySuccessful && (
                    <p role="status" className="text-sm text-success">
                        Password updated successfully.
                    </p>
                )}

                <div className="flex justify-end">
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="w-full rounded-md border border-line px-4 py-2.5 text-sm font-semibold text-ink hover:bg-page disabled:cursor-wait disabled:opacity-60 sm:w-auto"
                    >
                        {form.processing
                            ? hasPassword
                                ? 'Updating…'
                                : 'Setting…'
                            : hasPassword
                              ? 'Update password'
                              : 'Set password'}
                    </button>
                </div>
            </form>
        </section>
    );
}
