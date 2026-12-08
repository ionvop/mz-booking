import { router } from '@inertiajs/react';
import { useState } from 'react';

import Modal from '@/components/ui/Modal';
import Pagination from '@/components/ui/Pagination';
import { role as updateUserRole } from '@/routes/admin/users';
import type { Paginated, Role } from '@/types';

export type ManagedUser = {
    id: number;
    username: string;
    full_name: string | null;
    email: string | null;
    role: Role;
};

type PendingRoleChange = {
    user: ManagedUser;
    role: Role;
};

type Props = {
    users: Paginated<ManagedUser>;
    pageUrl: (page: number) => string;
};

const roles: { value: Role; label: string }[] = [
    { value: 'member', label: 'Member' },
    { value: 'staff', label: 'Staff' },
    { value: 'admin', label: 'Admin' },
];

const selectClass =
    'w-full rounded-md border border-line bg-card px-3 py-2 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';

export default function UserRoleManagement({ users, pageUrl }: Props) {
    const [pendingChange, setPendingChange] =
        useState<PendingRoleChange | null>(null);
    const [processing, setProcessing] = useState(false);
    const [roleError, setRoleError] = useState<string | null>(null);

    function closeConfirmation(): void {
        if (processing) {
            return;
        }

        setPendingChange(null);
        setRoleError(null);
    }

    function confirmRoleChange(): void {
        if (pendingChange === null || processing) {
            return;
        }

        setProcessing(true);
        setRoleError(null);

        router.patch(
            updateUserRole.url({ user: pendingChange.user.id }),
            { role: pendingChange.role },
            {
                preserveScroll: true,
                onSuccess: () => setPendingChange(null),
                onError: (errors) => {
                    const message = errors.role;
                    setRoleError(
                        typeof message === 'string'
                            ? message
                            : 'The user role could not be changed.',
                    );
                },
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <>
            <section className="rounded-card bg-card p-6 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="font-display text-xl font-semibold text-ink">
                            User roles
                        </h2>
                        <p className="mt-1 text-sm text-muted">
                            Manage access for registered users.
                        </p>
                    </div>
                    <span className="text-sm text-muted">
                        {users.total} {users.total === 1 ? 'user' : 'users'}
                    </span>
                </div>

                <div className="mt-5 overflow-x-auto">
                    <table className="w-full min-w-[520px] border-collapse text-left">
                        <thead>
                            <tr className="border-b border-line text-xs font-semibold text-muted uppercase">
                                <th scope="col" className="pr-4 pb-3">
                                    User
                                </th>
                                <th scope="col" className="pr-4 pb-3">
                                    Email
                                </th>
                                <th scope="col" className="w-44 pb-3">
                                    Role
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {users.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={3}
                                        className="py-6 text-center text-sm text-muted"
                                    >
                                        No users found.
                                    </td>
                                </tr>
                            ) : (
                                users.data.map((user) => (
                                    <tr
                                        key={user.id}
                                        className="border-b border-line last:border-0"
                                    >
                                        <th
                                            scope="row"
                                            className="py-3 pr-4 text-sm font-medium text-ink"
                                        >
                                            {user.full_name ?? user.username}
                                        </th>
                                        <td className="py-3 pr-4 text-sm text-muted">
                                            {user.email ?? 'No email address'}
                                        </td>
                                        <td className="py-3">
                                            <select
                                                aria-label={`Role for ${user.username}`}
                                                value={user.role}
                                                onChange={(event) => {
                                                    const nextRole = event
                                                        .currentTarget
                                                        .value as Role;

                                                    if (
                                                        nextRole === user.role
                                                    ) {
                                                        return;
                                                    }

                                                    setRoleError(null);
                                                    setPendingChange({
                                                        user,
                                                        role: nextRole,
                                                    });
                                                }}
                                                disabled={processing}
                                                className={selectClass}
                                            >
                                                {roles.map((roleOption) => (
                                                    <option
                                                        key={roleOption.value}
                                                        value={roleOption.value}
                                                    >
                                                        {roleOption.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination meta={users} urlForPage={pageUrl} />
            </section>

            <Modal
                open={pendingChange !== null}
                onClose={closeConfirmation}
                title="Confirm role change"
                description={
                    pendingChange
                        ? `Change ${pendingChange.user.full_name ?? pendingChange.user.username}'s role to ${pendingChange.role}?`
                        : undefined
                }
                footer={
                    <>
                        <button
                            type="button"
                            onClick={closeConfirmation}
                            disabled={processing}
                            className="rounded-md border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-tint-1 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            onClick={confirmRoleChange}
                            disabled={processing || pendingChange === null}
                            className="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-card hover:bg-dark disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing ? 'Saving...' : 'Confirm change'}
                        </button>
                    </>
                }
            >
                <div className="space-y-3">
                    <p className="text-sm text-muted">
                        The updated role takes effect on the user's next
                        request.
                    </p>
                    {roleError && (
                        <p
                            role="alert"
                            className="rounded-md border border-error/30 bg-error/10 px-3 py-2 text-sm font-medium text-error"
                        >
                            {roleError}
                        </p>
                    )}
                </div>
            </Modal>
        </>
    );
}
