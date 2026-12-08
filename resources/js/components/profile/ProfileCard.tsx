import type { User } from '@/types';

type ProfileCardProps = {
    user: User;
};

const accountTypes = {
    member: 'Member',
    staff: 'Club staff',
    admin: 'Club admin',
} as const;

function getInitials(name: string): string {
    const initials = name
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('');

    return initials.toUpperCase() || '?';
}

function getMemberSinceYear(createdAt: string): string {
    const createdAtDate = new Date(createdAt);

    return Number.isNaN(createdAtDate.getTime())
        ? '—'
        : String(createdAtDate.getFullYear());
}

export default function ProfileCard({ user }: ProfileCardProps) {
    const displayName = user.full_name?.trim() || user.username;

    return (
        <aside className="overflow-hidden rounded-card border border-line bg-card shadow-sm">
            <div
                aria-hidden="true"
                className="h-28 bg-gradient-to-br from-tint-1 via-tint-2 to-tint-3"
            />
            <div className="-mt-11 flex justify-center">
                {user.avatar_url ? (
                    <img
                        src={user.avatar_url}
                        alt={`${displayName}'s profile`}
                        className="size-22 rounded-full border-4 border-card bg-tint-2 object-cover"
                    />
                ) : (
                    <div
                        aria-label={`${displayName}'s initials`}
                        className="grid size-22 place-items-center rounded-full border-4 border-card bg-tint-2 font-display text-2xl font-semibold text-primary"
                    >
                        {getInitials(displayName)}
                    </div>
                )}
            </div>

            <div className="px-5 pt-3 pb-5 text-center">
                <h2 className="font-display text-xl font-semibold text-ink">
                    {displayName}
                </h2>
                <p className="mt-1 text-sm break-words text-muted">
                    {user.email ?? 'No email address'}
                </p>
                <span className="mt-3 inline-flex rounded-full bg-tint-2 px-3 py-1 text-xs font-semibold text-success capitalize">
                    {user.role}
                </span>
            </div>

            <dl className="mx-5 border-t border-line py-3">
                <div className="flex items-center justify-between gap-3 py-2">
                    <dt className="text-sm text-muted">Username</dt>
                    <dd className="text-right text-sm font-semibold break-all text-ink">
                        {user.username}
                    </dd>
                </div>
                <div className="flex items-center justify-between gap-3 py-2">
                    <dt className="text-sm text-muted">Account type</dt>
                    <dd className="text-right text-sm font-semibold text-ink">
                        {accountTypes[user.role]}
                    </dd>
                </div>
                <div className="flex items-center justify-between gap-3 py-2">
                    <dt className="text-sm text-muted">Status</dt>
                    <dd className="inline-flex items-center gap-2 text-sm font-semibold text-success">
                        <span
                            aria-hidden="true"
                            className="size-2 rounded-full bg-primary"
                        />
                        Active
                    </dd>
                </div>
                <div className="flex items-center justify-between gap-3 py-2">
                    <dt className="text-sm text-muted">Phone</dt>
                    <dd className="text-right text-sm font-semibold text-ink">
                        {user.phone ?? 'Not provided'}
                    </dd>
                </div>
                <div className="flex items-center justify-between gap-3 py-2">
                    <dt className="text-sm text-muted">Member since</dt>
                    <dd className="text-sm font-semibold text-ink">
                        {getMemberSinceYear(user.created_at)}
                    </dd>
                </div>
            </dl>
        </aside>
    );
}
