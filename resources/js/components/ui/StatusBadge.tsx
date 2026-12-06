import { cn } from '@/lib/utils';
import type { BookingStatus } from '@/types';

type StatusBadgeProps = {
    status: BookingStatus;
    className?: string;
};

const statusStyles: Record<BookingStatus, string> = {
    Pending: 'bg-[#fef3c7] text-[#92400e]',
    Confirmed: 'bg-tint-3 text-success',
    Blocked: 'bg-[#fee2e2] text-[#991b1b]',
    Cancelled: 'bg-page text-muted',
};

export default function StatusBadge({ status, className }: StatusBadgeProps) {
    return (
        <span
            className={cn(
                'inline-flex w-max items-center rounded-full px-2.5 py-1 text-xs font-semibold',
                statusStyles[status],
                className,
            )}
        >
            {status}
        </span>
    );
}
