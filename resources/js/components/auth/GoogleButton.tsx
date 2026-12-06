import { redirect as googleRedirect } from '@/routes/google';

type GoogleButtonProps = {
    available?: boolean;
};

export default function GoogleButton({ available = true }: GoogleButtonProps) {
    const className =
        'mt-6 flex w-full items-center justify-center gap-3 rounded-md border border-line bg-card px-4 py-2 text-sm font-semibold text-ink hover:bg-page disabled:cursor-not-allowed disabled:opacity-60';

    const mark = (
        <svg viewBox="0 0 24 24" aria-hidden="true" className="h-5 w-5">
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
    );

    if (!available) {
        return (
            <div>
                <button type="button" disabled className={className}>
                    {mark}
                    Continue with Google
                </button>
                <p className="mt-1 text-center text-xs text-muted">
                    Google sign-in is coming soon.
                </p>
            </div>
        );
    }

    return (
        <a href={googleRedirect.url()} className={className}>
            {mark}
            Continue with Google
        </a>
    );
}
