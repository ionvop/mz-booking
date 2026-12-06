import type { ReactNode } from 'react';

import EmptyState from './EmptyState';

type RestrictedStateProps = {
    title?: string;
    description?: string;
    action?: ReactNode;
    className?: string;
};

export default function RestrictedState({
    title = 'Staff access required',
    description = 'This area is only available to staff and administrators.',
    action,
    className,
}: RestrictedStateProps) {
    return (
        <EmptyState
            eyebrow="Access restricted"
            title={title}
            description={description}
            action={action}
            className={className}
        />
    );
}
