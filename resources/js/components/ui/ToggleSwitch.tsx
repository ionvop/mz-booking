import { useId } from 'react';

import { cn } from '@/lib/utils';

type ToggleSwitchProps = {
    checked: boolean;
    onChange: (checked: boolean) => void;
    label: string;
    description?: string;
    disabled?: boolean;
    className?: string;
};

export default function ToggleSwitch({
    checked,
    onChange,
    label,
    description,
    disabled = false,
    className,
}: ToggleSwitchProps) {
    const labelId = useId();
    const descriptionId = useId();

    return (
        <div
            className={cn('flex items-center justify-between gap-4', className)}
        >
            <div>
                <button
                    type="button"
                    id={labelId}
                    disabled={disabled}
                    onClick={() => onChange(!checked)}
                    className="cursor-pointer text-left text-sm font-medium text-ink disabled:cursor-not-allowed"
                >
                    {label}
                </button>
                {description && (
                    <p id={descriptionId} className="mt-0.5 text-xs text-muted">
                        {description}
                    </p>
                )}
            </div>
            <button
                type="button"
                role="switch"
                aria-checked={checked}
                aria-labelledby={labelId}
                aria-describedby={description ? descriptionId : undefined}
                disabled={disabled}
                onClick={() => onChange(!checked)}
                className={cn(
                    'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors disabled:cursor-not-allowed disabled:opacity-50',
                    checked ? 'bg-primary' : 'bg-line',
                )}
            >
                <span
                    className={cn(
                        'inline-block h-5 w-5 transform rounded-full bg-card shadow-sm transition-transform',
                        checked ? 'translate-x-[22px]' : 'translate-x-0.5',
                    )}
                />
            </button>
        </div>
    );
}
