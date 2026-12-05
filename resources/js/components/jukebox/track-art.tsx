import { Music } from 'lucide-react';
import { cn } from '@/lib/utils';

export function TrackArt({
    src,
    alt,
    className,
}: {
    src: string | null | undefined;
    alt: string;
    className?: string;
}) {
    if (!src) {
        return (
            <div
                className={cn(
                    'flex shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground',
                    className,
                )}
            >
                <Music className="size-1/3" />
            </div>
        );
    }

    return (
        <img
            src={src}
            alt={alt}
            loading="lazy"
            className={cn('shrink-0 rounded-md object-cover', className)}
        />
    );
}
