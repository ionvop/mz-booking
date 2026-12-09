import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { update } from '@/actions/App/Http/Controllers/Profile/ProfileController';
import { Icon } from '@/components/ui/icons';
import type { User } from '@/types';

type AccountDetailsProps = {
    user: User;
};

const inputClassName =
    'w-full rounded-md border border-line bg-card px-3 py-2.5 text-sm text-ink outline-none transition focus:border-primary focus:ring-2 focus:ring-tint-3 disabled:cursor-not-allowed disabled:bg-page';

export default function AccountDetails({ user }: AccountDetailsProps) {
    const form = useForm({
        full_name: user.full_name ?? '',
        email: user.email ?? '',
        phone: user.phone ?? '',
        avatar: null as File | null,
        _method: 'PUT',
    });

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (form.data.avatar) {
            form.post(update.url(), {
                forceFormData: true,
                preserveScroll: true,
            });

            return;
        }

        form.put(update.url(), {
            preserveScroll: true,
        });
    }

    return (
        <section className="rounded-card bg-card p-5 shadow-sm sm:p-6">
            <div className="mb-5">
                <p className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                    Personal information
                </p>
                <h2 className="mt-1 font-display text-lg font-semibold text-ink">
                    Account details
                </h2>
            </div>

            <form onSubmit={submit} className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="space-y-1.5">
                        <label
                            htmlFor="profile-full-name"
                            className="text-sm font-medium text-ink"
                        >
                            Full name
                        </label>
                        <input
                            id="profile-full-name"
                            type="text"
                            autoComplete="name"
                            maxLength={100}
                            value={form.data.full_name}
                            onChange={(event) =>
                                form.setData('full_name', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.full_name)}
                            aria-describedby={
                                form.errors.full_name
                                    ? 'profile-full-name-error'
                                    : undefined
                            }
                            disabled={form.processing}
                            className={inputClassName}
                        />
                        {form.errors.full_name && (
                            <p
                                id="profile-full-name-error"
                                role="alert"
                                className="text-xs text-error"
                            >
                                {form.errors.full_name}
                            </p>
                        )}
                    </div>

                    <div className="space-y-1.5">
                        <div className="group relative flex items-center gap-1.5">
                            <label
                                htmlFor="profile-email"
                                className="text-sm font-medium text-ink"
                            >
                                Email address{' '}
                                <span className="text-muted">(optional)</span>
                            </label>
                            <button
                                type="button"
                                aria-label="Why is an email address needed?"
                                aria-describedby="profile-email-google-tooltip"
                                className="inline-flex rounded-full text-muted transition hover:text-primary focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
                            >
                                <Icon name="info" className="h-4 w-4" />
                            </button>
                            <span
                                id="profile-email-google-tooltip"
                                role="tooltip"
                                className="pointer-events-none invisible absolute bottom-full left-0 z-10 mb-2 w-full max-w-xs rounded-md bg-ink px-3 py-2 text-xs leading-relaxed text-card opacity-0 shadow-sm transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100"
                            >
                                This email address is used to sign in with
                                Google. Use the same address as your Google
                                account.
                            </span>
                        </div>
                        <input
                            id="profile-email"
                            type="email"
                            autoComplete="email"
                            maxLength={255}
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.email)}
                            aria-describedby={
                                form.errors.email
                                    ? 'profile-email-error'
                                    : undefined
                            }
                            disabled={form.processing}
                            className={inputClassName}
                        />
                        {form.errors.email && (
                            <p
                                id="profile-email-error"
                                role="alert"
                                className="text-xs text-error"
                            >
                                {form.errors.email}
                            </p>
                        )}
                    </div>

                    <div className="space-y-1.5">
                        <label
                            htmlFor="profile-phone"
                            className="text-sm font-medium text-ink"
                        >
                            Phone number{' '}
                            <span className="text-muted">(optional)</span>
                        </label>
                        <input
                            id="profile-phone"
                            type="tel"
                            autoComplete="tel"
                            maxLength={20}
                            value={form.data.phone}
                            onChange={(event) =>
                                form.setData('phone', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.phone)}
                            aria-describedby={
                                form.errors.phone
                                    ? 'profile-phone-error'
                                    : undefined
                            }
                            disabled={form.processing}
                            className={inputClassName}
                        />
                        {form.errors.phone && (
                            <p
                                id="profile-phone-error"
                                role="alert"
                                className="text-xs text-error"
                            >
                                {form.errors.phone}
                            </p>
                        )}
                    </div>
                </div>

                <div className="space-y-1.5">
                    <label
                        htmlFor="profile-avatar"
                        className="text-sm font-medium text-ink"
                    >
                        Profile photo{' '}
                        <span className="text-muted">(optional)</span>
                    </label>
                    <input
                        id="profile-avatar"
                        type="file"
                        accept="image/jpeg,image/png"
                        onChange={(event) =>
                            form.setData(
                                'avatar',
                                event.target.files?.[0] ?? null,
                            )
                        }
                        aria-invalid={Boolean(form.errors.avatar)}
                        aria-describedby={
                            form.errors.avatar
                                ? 'profile-avatar-error'
                                : undefined
                        }
                        disabled={form.processing}
                        className="block w-full text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-tint-2 file:px-3 file:py-2 file:font-semibold file:text-success hover:file:bg-tint-3"
                    />
                    <p className="text-xs text-muted">
                        JPG or PNG, up to 2 MB.
                        {form.data.avatar
                            ? ` Selected: ${form.data.avatar.name}`
                            : ''}
                    </p>
                    {form.errors.avatar && (
                        <p
                            id="profile-avatar-error"
                            role="alert"
                            className="text-xs text-error"
                        >
                            {form.errors.avatar}
                        </p>
                    )}
                </div>

                {form.recentlySuccessful && (
                    <p role="status" className="text-sm text-success">
                        Profile details saved.
                    </p>
                )}

                <div className="flex justify-end">
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="w-full rounded-md bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-dark disabled:cursor-wait disabled:opacity-60 sm:w-auto"
                    >
                        {form.processing ? 'Saving…' : 'Save changes'}
                    </button>
                </div>
            </form>
        </section>
    );
}
