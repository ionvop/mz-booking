import { useEffect } from 'react';

import Sidebar from './Sidebar';

type MobileDrawerProps = {
    open: boolean;
    onOpen: () => void;
    onClose: () => void;
};

export default function MobileDrawer({
    open,
    onOpen,
    onClose,
}: MobileDrawerProps) {
    useEffect(() => {
        if (!open) {
            return;
        }

        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', handleKeyDown);
        };
    }, [open, onClose]);

    return (
        <div className="hidden max-[650px]:block">
            <header className="fixed inset-x-0 top-0 z-30 flex h-16 items-center justify-between border-b border-line bg-card px-4">
                <div className="flex items-center gap-2">
                    <img
                        src="/images/mz-logo.jpg"
                        alt="MZ Racquet Zone"
                        className="h-8 w-8 rounded-full object-cover"
                    />
                    <span className="font-display text-sm font-semibold text-ink">
                        MZ Racquet Zone
                    </span>
                </div>
                <button
                    type="button"
                    onClick={onOpen}
                    aria-label="Open navigation"
                    aria-expanded={open}
                    className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-line text-ink"
                >
                    <svg
                        aria-hidden="true"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.8"
                        strokeLinecap="round"
                        className="h-5 w-5"
                    >
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
            </header>

            <div
                aria-hidden={!open}
                className={`fixed inset-0 z-40 bg-black/40 transition-opacity ${open ? 'opacity-100' : 'pointer-events-none opacity-0'}`}
                onClick={onClose}
            />

            <div
                role="dialog"
                aria-modal="true"
                aria-label="Navigation"
                aria-hidden={!open}
                className={`fixed inset-y-0 left-0 z-50 w-[var(--width-sidebar)] max-w-[85vw] transform bg-card shadow-xl transition-transform duration-200 ${open ? 'translate-x-0' : '-translate-x-full'}`}
            >
                <button
                    type="button"
                    onClick={onClose}
                    aria-label="Close navigation"
                    className="absolute top-4 right-4 z-10 inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-tint-1 hover:text-ink"
                >
                    <svg
                        aria-hidden="true"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.8"
                        strokeLinecap="round"
                        className="h-5 w-5"
                    >
                        <path d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
                <Sidebar onNavigate={onClose} />
            </div>
        </div>
    );
}
