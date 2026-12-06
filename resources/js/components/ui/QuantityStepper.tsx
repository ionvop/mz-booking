import { cn } from '@/lib/utils';

import { Icon } from './icons';

type QuantityStepperProps = {
    value: number;
    onChange: (value: number) => void;
    label: string;
    min?: number;
    max?: number;
    className?: string;
};

export default function QuantityStepper({
    value,
    onChange,
    label,
    min = 0,
    max,
    className,
}: QuantityStepperProps) {
    const decreaseDisabled = value <= min;
    const increaseDisabled = max !== undefined && value >= max;

    const update = (next: number) => {
        const clamped = Math.max(
            min,
            max === undefined ? next : Math.min(next, max),
        );
        onChange(clamped);
    };

    return (
        <div className={cn('inline-flex items-center gap-2', className)}>
            <button
                type="button"
                onClick={() => update(value - 1)}
                disabled={decreaseDisabled}
                aria-label={`Decrease quantity of ${label}`}
                className="inline-flex h-7 w-7 items-center justify-center rounded-md border border-line bg-card text-primary disabled:cursor-not-allowed disabled:opacity-40"
            >
                <Icon name="minus" className="h-4 w-4" />
            </button>
            <output
                aria-label={`Quantity of ${label}`}
                className="min-w-6 text-center text-sm font-semibold text-ink"
            >
                {value}
            </output>
            <button
                type="button"
                onClick={() => update(value + 1)}
                disabled={increaseDisabled}
                aria-label={`Increase quantity of ${label}`}
                className="inline-flex h-7 w-7 items-center justify-center rounded-md border border-line bg-card text-primary disabled:cursor-not-allowed disabled:opacity-40"
            >
                <Icon name="plus" className="h-4 w-4" />
            </button>
        </div>
    );
}
