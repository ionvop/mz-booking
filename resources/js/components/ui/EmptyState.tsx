import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

type EmptyStateProps = {
    title: string;
    description?: string;
    eyebrow?: string;
    action?: ReactNode;
    className?: string;
};

export default function EmptyState({
    title,
    description,
    eyebrow,
    action,
    className,
}: EmptyStateProps) {
    return (
        <div
            className={cn(
                'rounded-card bg-card p-8 text-center shadow-sm',
                className,
            )}
        >
            {eyebrow && (
                <p className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                    {eyebrow}
                </p>
            )}
            <h2 className="font-display text-lg font-semibold text-ink">
                {title}
            </h2>
            {description && (
                <p className="mx-auto mt-2 max-w-md text-sm text-muted">
                    {description}
                </p>
            )}
            {action && <div className="mt-5 flex justify-center">{action}</div>}
        </div>
    );
}
