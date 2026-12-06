import { useState } from 'react';
import type { ReactNode } from 'react';

import MobileDrawer from './MobileDrawer';
import Sidebar from './Sidebar';
import Topbar from './Topbar';

type AppShellProps = {
    children: ReactNode;
    title?: string;
};

export default function AppShell({ children, title }: AppShellProps) {
    const [drawerOpen, setDrawerOpen] = useState(false);

    return (
        <div className="min-h-screen bg-page">
            <div className="hidden min-[651px]:block">
                <div className="fixed inset-y-0 left-0 z-30 w-[var(--width-sidebar)]">
                    <Sidebar />
                </div>
            </div>

            <MobileDrawer
                open={drawerOpen}
                onOpen={() => setDrawerOpen(true)}
                onClose={() => setDrawerOpen(false)}
            />

            <div className="min-[651px]:pl-[var(--width-sidebar)]">
                <div className="max-[650px]:pt-16">
                    <Topbar title={title} />
                </div>

                <main className="mx-auto w-full max-w-content px-4 py-8 sm:px-6 lg:px-8">
                    {children}
                </main>

                <footer className="mx-auto w-full max-w-content px-4 pb-8 sm:px-6 lg:px-8">
                    <p className="text-center text-xs text-muted">
                        © 2026 MZ Racquet Zone
                    </p>
                </footer>
            </div>
        </div>
    );
}
