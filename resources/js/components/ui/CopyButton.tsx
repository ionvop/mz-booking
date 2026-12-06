import { useEffect, useRef, useState } from 'react';

import { cn } from '@/lib/utils';

import { Icon } from './icons';

type CopyButtonProps = {
    value: string;
    label?: string;
    copiedLabel?: string;
    className?: string;
};

async function writeToClipboard(value: string): Promise<boolean> {
    if (navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(value);
            return true;
        } catch {
            // Fall through to the legacy path below.
        }
    }

    const textarea = document.createElement('textarea');
    textarea.value = value;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();

    try {
        return document.execCommand('copy');
    } catch {
        return false;
    } finally {
        textarea.remove();
    }
}

export default function CopyButton({
    value,
    label = 'Copy',
    copiedLabel = 'Copied',
    className,
}: CopyButtonProps) {
    const [copied, setCopied] = useState(false);
    const timerRef = useRef<number | null>(null);

    useEffect(() => {
        return () => {
            if (timerRef.current !== null) {
                window.clearTimeout(timerRef.current);
            }
        };
    }, []);

    const handleClick = async () => {
        const succeeded = await writeToClipboard(value);
        if (!succeeded) {
            return;
        }

        setCopied(true);
        if (timerRef.current !== null) {
            window.clearTimeout(timerRef.current);
        }
        timerRef.current = window.setTimeout(() => {
            setCopied(false);
            timerRef.current = null;
        }, 1800);
    };

    return (
        <>
            <button
                type="button"
                onClick={() => void handleClick()}
                aria-label={`${label} ${value}`}
                className={cn(
                    'inline-flex items-center gap-1.5 rounded-md border border-line bg-card px-2.5 py-1.5 text-xs font-semibold text-primary hover:bg-tint-1',
                    className,
                )}
            >
                <Icon name={copied ? 'check' : 'copy'} className="h-4 w-4" />
                {copied ? copiedLabel : label}
            </button>
            <span aria-live="polite" className="sr-only">
                {copied ? copiedLabel : ''}
            </span>
        </>
    );
}
