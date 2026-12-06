import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import GoogleButton from '@/components/auth/GoogleButton';

type AuthCardProps = {
    title: string;
    description: string;
    fieldNames: string[];
    children: ReactNode;
    eyebrow?: string;
};

export default function AuthCard({
    title,
    description,
    fieldNames,
    children,
    eyebrow = 'Member portal',
}: AuthCardProps) {
    const errors = usePage().props.errors;
    const generalErrors = Object.entries(errors).filter(
        ([key, message]) =>
            !fieldNames.includes(key) &&
            typeof message === 'string' &&
            message.length > 0,
    );

    return (
        <main className="flex min-h-screen items-center justify-center bg-page px-4 py-12">
            <div className="w-full max-w-[430px] rounded-card bg-card p-8 shadow-sm max-[480px]:p-5">
                <div className="text-center">
                    <img
                        src="/images/mz-logo.jpg"
                        alt="MZ Racquet Zone"
                        className="mx-auto h-12 w-12 rounded-full object-cover"
                    />
                    <p className="mt-3 text-[10px] font-semibold tracking-widest text-muted uppercase">
                        {eyebrow}
                    </p>
                    <h1 className="mt-1 font-display text-2xl font-semibold text-ink">
                        {title}
                    </h1>
                    <p className="mt-2 text-sm text-muted">{description}</p>
                </div>

                {generalErrors.length > 0 && (
                    <div
                        className="mt-4 space-y-1 rounded-md border border-error bg-error/10 px-3 py-2 text-sm text-error"
                        role="alert"
                    >
                        {generalErrors.map(([key, message]) => (
                            <p key={key}>{message}</p>
                        ))}
                    </div>
                )}

                <GoogleButton />

                <div className="my-6 flex items-center gap-3">
                    <span className="h-px flex-1 bg-line" />
                    <span className="text-xs text-muted">or</span>
                    <span className="h-px flex-1 bg-line" />
                </div>

                {children}
            </div>
        </main>
    );
}
