import { usePage } from '@inertiajs/react';

import type { User } from '@/types';

import { cn } from '@/lib/utils';

type UserAvatarProps = {
    user: User | null;
    className?: string;
};

export function UserAvatar({ user, className }: UserAvatarProps) {
    const name = user?.full_name ?? user?.username ?? '';
    const initials = name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');

    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-tint-3 text-sm font-semibold text-success',
                className,
            )}
        >
            {user?.avatar_url ? (
                <img
                    src={user.avatar_url}
                    alt={name || 'User avatar'}
                    className="h-full w-full object-cover"
                />
            ) : (
                initials || '?'
            )}
        </span>
    );
}

function humaniseComponent(component: string): string {
    const name = component.split('/').pop() ?? component;
    return name.replace(/([a-z])([A-Z])/g, '$1 $2').replace(/_/g, ' ');
}

type TopbarProps = {
    title?: string;
};

export default function Topbar({ title }: TopbarProps) {
    const { auth } = usePage().props;
    const resolvedTitle = title ?? humaniseComponent(usePage().component);

    return (
        <header className="sticky top-0 z-20 flex h-[var(--height-topbar)] items-center justify-between border-b border-line bg-card px-6">
            <div className="min-w-0">
                <p className="text-[10px] tracking-widest text-muted uppercase">
                    MZ Racquet Zone
                </p>
                <h1 className="truncate font-display text-lg font-semibold text-ink">
                    {resolvedTitle}
                </h1>
            </div>
            <div className="flex items-center gap-3">
                <div className="hidden text-right sm:block">
                    <p className="text-sm font-medium text-ink">
                        {auth.user?.full_name ?? auth.user?.username ?? 'Guest'}
                    </p>
                    <p className="text-xs text-muted capitalize">
                        {auth.user?.role ?? 'member'}
                    </p>
                </div>
                <UserAvatar user={auth.user} className="h-10 w-10" />
            </div>
        </header>
    );
}
