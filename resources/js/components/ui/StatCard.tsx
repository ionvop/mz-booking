import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

type StatCardProps = {
    label: string;
    value: string | number;
    context?: ReactNode;
    className?: string;
};

export default function StatCard({
    label,
    value,
    context,
    className,
}: StatCardProps) {
    return (
        <div className={cn('rounded-card bg-card p-5 shadow-sm', className)}>
            <p className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                {label}
            </p>
            <p className="mt-2 font-display text-2xl font-semibold text-ink">
                {value}
            </p>
            {context && <p className="mt-1 text-xs text-muted">{context}</p>}
        </div>
    );
}
