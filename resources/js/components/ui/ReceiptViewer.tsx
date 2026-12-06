import { cn } from '@/lib/utils';

import { Icon } from './icons';

type ReceiptViewerProps = {
    url: string;
    fileName?: string;
    className?: string;
};

function isPdf(url: string, fileName?: string): boolean {
    return /\.pdf(?:$|\?)/i.test(fileName ?? url);
}

export default function ReceiptViewer({
    url,
    fileName,
    className,
}: ReceiptViewerProps) {
    const label = fileName ?? 'Payment receipt';

    if (isPdf(url, fileName)) {
        return (
            <iframe
                src={url}
                title={label}
                className={cn(
                    'max-h-[65vh] min-h-[260px] w-full rounded-md border border-line bg-page',
                    className,
                )}
            />
        );
    }

    if (/\.(png|jpe?g|gif|webp|bmp|svg)(?:$|\?)/i.test(fileName ?? url)) {
        return (
            <img
                src={url}
                alt={label}
                className={cn(
                    'max-h-[65vh] w-full rounded-md border border-line bg-page object-contain',
                    className,
                )}
            />
        );
    }

    return (
        <a
            href={url}
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex items-center gap-2 rounded-md text-sm font-semibold text-primary underline underline-offset-4"
        >
            <Icon name="file" className="h-4 w-4" />
            Open {label}
            <Icon name="external-link" className="h-4 w-4" />
        </a>
    );
}
