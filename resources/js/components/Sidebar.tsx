import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { destroy as logout } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as auditIndex } from '@/routes/admin/audit-logs';
import {
    create as bookingsCreate,
    index as bookingsIndex,
} from '@/routes/bookings';
import { index as posIndex } from '@/routes/pos';
import { show as profileShow } from '@/routes/profile';
import { dashboard as staffDashboard } from '@/routes/staff';
import type { Role } from '@/types';

import { UserAvatar } from './Topbar';

type IconName =
    | 'calendar'
    | 'list'
    | 'dashboard'
    | 'audit'
    | 'pos'
    | 'profile'
    | 'logout';

const icons: Record<IconName, ReactNode> = {
    calendar: (
        <>
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M3 10h18M8 3v4M16 3v4" />
        </>
    ),
    list: (
        <>
            <path d="M9 6h12M9 12h12M9 18h12" />
            <circle cx="4" cy="6" r="1" />
            <circle cx="4" cy="12" r="1" />
            <circle cx="4" cy="18" r="1" />
        </>
    ),
    dashboard: (
        <>
            <rect x="3" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="3" width="7" height="7" rx="1" />
            <rect x="3" y="14" width="7" height="7" rx="1" />
            <rect x="14" y="14" width="7" height="7" rx="1" />
        </>
    ),
    audit: (
        <>
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" />
            <path d="M14 3v5h5M9 13h6M9 17h4" />
        </>
    ),
    pos: (
        <>
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="M3 10h18M7 15h4" />
        </>
    ),
    profile: (
        <>
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21c0-4 3.6-6 8-6s8 2 8 6" />
        </>
    ),
    logout: (
        <>
            <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5" />
            <path d="m14 8 4 4-4 4M18 12H9" />
        </>
    ),
};

function NavIcon({ name }: { name: IconName }) {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.7"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="h-5 w-5 shrink-0"
        >
            {icons[name]}
        </svg>
    );
}

type NavItem = {
    label: string;
    icon: IconName;
    href?: string;
    method?: 'post';
    badge?: number;
    disabled?: boolean;
    active?: boolean;
    onNavigate?: () => void;
};

function NavLink({
    label,
    icon,
    href,
    method,
    badge,
    disabled = false,
    active = false,
    onNavigate,
}: NavItem) {
    const classes = [
        'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors',
        active
            ? 'bg-tint-2 font-medium text-success'
            : 'text-muted hover:bg-tint-1 hover:text-ink',
        disabled ? 'cursor-not-allowed opacity-60' : '',
    ]
        .filter(Boolean)
        .join(' ');

    const content = (
        <>
            <NavIcon name={icon} />
            <span className="flex-1 text-left">{label}</span>
            {badge !== undefined && (
                <span className="rounded-full bg-tint-3 px-2 py-0.5 text-xs font-semibold text-success">
                    {badge}
                </span>
            )}
            {disabled && (
                <span className="text-[10px] tracking-wide text-muted uppercase">
                    Soon
                </span>
            )}
        </>
    );

    if (disabled || !href) {
        return (
            <span className={classes} aria-disabled="true">
                {content}
            </span>
        );
    }

    return (
        <Link
            href={href}
            method={method}
            as={method === 'post' ? 'button' : undefined}
            onClick={onNavigate}
            aria-current={active ? 'page' : undefined}
            className={classes}
        >
            {content}
        </Link>
    );
}

type SidebarProps = {
    onNavigate?: () => void;
};

export default function Sidebar({ onNavigate }: SidebarProps) {
    const { auth, bookingsCount } = usePage().props;
    const user = auth.user;
    const role: Role | undefined = user?.role;
    const isStaff = role === 'staff' || role === 'admin';
    const component = usePage().component;

    return (
        <aside className="flex h-full flex-col border-r border-line bg-card">
            <div className="flex items-center gap-3 border-b border-line px-5 py-5">
                <img
                    src="/images/mz-logo.jpg"
                    alt="MZ Racquet Zone"
                    className="h-10 w-10 rounded-full object-cover"
                />
                <div className="min-w-0">
                    <p className="truncate font-display text-sm font-semibold text-ink">
                        MZ Racquet Zone
                    </p>
                    <p className="text-[10px] tracking-widest text-muted uppercase">
                        Booking portal
                    </p>
                </div>
            </div>

            <nav aria-label="Main navigation" className="flex-1 space-y-1 p-4">
                <NavLink
                    label="Book a Court"
                    icon="calendar"
                    href={bookingsCreate.url()}
                    active={component === 'bookings/Create'}
                    onNavigate={onNavigate}
                />
                <NavLink
                    label="My Bookings"
                    icon="list"
                    href={bookingsIndex.url()}
                    badge={bookingsCount}
                    active={component === 'bookings/Index'}
                    onNavigate={onNavigate}
                />
                {role === 'staff' && (
                    <NavLink
                        label="Staff Dashboard"
                        icon="dashboard"
                        href={staffDashboard.url()}
                        active={component === 'staff/Dashboard'}
                        onNavigate={onNavigate}
                    />
                )}
                {role === 'admin' && (
                    <>
                        <NavLink
                            label="Admin Dashboard"
                            icon="dashboard"
                            href={adminDashboard.url()}
                            active={component === 'admin/Dashboard'}
                            onNavigate={onNavigate}
                        />
                        <NavLink
                            label="Audit log"
                            icon="audit"
                            href={auditIndex.url()}
                            active={component === 'admin/AuditLog/Index'}
                            onNavigate={onNavigate}
                        />
                    </>
                )}
                {isStaff && (
                    <NavLink
                        label="Point of Sale"
                        icon="pos"
                        href={posIndex.url()}
                        active={component === 'pos/Index'}
                        onNavigate={onNavigate}
                    />
                )}
                <NavLink
                    label="Profile"
                    icon="profile"
                    href={profileShow.url()}
                    active={component === 'profile/Show'}
                    onNavigate={onNavigate}
                />
                <div className="pt-2">
                    <NavLink
                        label="Log out"
                        icon="logout"
                        href={logout.url()}
                        method="post"
                        onNavigate={onNavigate}
                    />
                </div>
            </nav>

            <div className="border-t border-line p-4">
                <div className="flex items-center gap-3">
                    <UserAvatar user={user} className="h-10 w-10" />
                    <div className="min-w-0">
                        <p className="truncate text-sm font-medium text-ink">
                            {user?.full_name ?? user?.username ?? 'Guest'}
                        </p>
                        <p className="text-xs text-muted capitalize">
                            {role ?? 'member'}
                        </p>
                    </div>
                </div>
            </div>
        </aside>
    );
}
