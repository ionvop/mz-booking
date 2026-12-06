import { cn } from '@/lib/utils';

import { Icon } from './icons';

type ProgressDotsProps = {
    steps: readonly string[];
    current: number;
    className?: string;
};

export default function ProgressDots({
    steps,
    current,
    className,
}: ProgressDotsProps) {
    return (
        <nav
            aria-label={`Step ${current} of ${steps.length}`}
            className={cn(
                'flex items-center rounded-card border border-line bg-card px-5 py-4',
                className,
            )}
        >
            <ol className="flex w-full items-center">
                {steps.map((step, index) => {
                    const number = index + 1;
                    const complete = number < current;
                    const active = number === current;

                    return (
                        <li
                            key={step}
                            aria-current={active ? 'step' : undefined}
                            className={cn(
                                'flex items-center gap-2 text-xs font-semibold whitespace-nowrap',
                                complete && 'text-dark',
                                active && 'text-primary',
                                !complete && !active && 'text-muted',
                            )}
                        >
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'grid h-6 w-6 shrink-0 place-items-center rounded-full border text-[10px]',
                                    complete &&
                                        'border-tint-3 bg-tint-3 text-dark',
                                    active &&
                                        'border-primary bg-primary text-card',
                                    !complete &&
                                        !active &&
                                        'border-line bg-card text-muted',
                                )}
                            >
                                {complete ? (
                                    <Icon
                                        name="check"
                                        className="h-3.5 w-3.5"
                                    />
                                ) : (
                                    number
                                )}
                            </span>
                            <span className="max-[650px]:hidden">{step}</span>
                            {index < steps.length - 1 && (
                                <span
                                    aria-hidden="true"
                                    className="mx-3 h-px flex-1 bg-line"
                                />
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
