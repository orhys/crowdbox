import { ChevronDown, ChevronUp, Sparkles, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { QueueEntry } from '@/types/jukebox';
import { TrackArt } from './track-art';

type Props = {
    entries: QueueEntry[];
    onVote?: (entry: QueueEntry, value: -1 | 0 | 1) => void;
    onVeto?: (entry: QueueEntry) => void;
    empty?: string;
};

export function QueueList({ entries, onVote, onVeto, empty }: Props) {
    if (entries.length === 0) {
        return empty ? (
            <p className="text-sm text-muted-foreground">{empty}</p>
        ) : null;
    }

    return (
        <ol className="divide-y rounded-xl border">
            {entries.map((entry) => (
                <li key={entry.id} className="flex items-center gap-3 p-3">
                    <TrackArt
                        src={entry.track.image_url}
                        alt={entry.track.album ?? entry.track.name}
                        className="size-11"
                    />
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium">
                            {entry.track.name}
                        </p>
                        <p className="truncate text-xs text-muted-foreground">
                            {entry.track.artists}
                        </p>
                        <p className="truncate text-xs text-muted-foreground">
                            {entry.status === 'sent' && 'Up next · '}
                            {entry.source === 'engine' ? (
                                <span className="inline-flex items-center gap-1">
                                    <Sparkles className="size-3" /> Picked for
                                    the room
                                </span>
                            ) : entry.mine ? (
                                'Your request'
                            ) : (
                                `Requested by ${entry.requested_by}`
                            )}
                        </p>
                    </div>

                    {onVote && entry.status === 'queued' && !entry.mine && (
                        <div className="flex items-center gap-1">
                            <Button
                                size="icon"
                                variant={
                                    entry.my_vote === 1 ? 'default' : 'ghost'
                                }
                                aria-label="Vote up"
                                aria-pressed={entry.my_vote === 1}
                                onClick={() =>
                                    onVote(entry, entry.my_vote === 1 ? 0 : 1)
                                }
                            >
                                <ChevronUp />
                            </Button>
                            <span
                                className={cn(
                                    'w-6 text-center text-sm tabular-nums',
                                    entry.score < 0 && 'text-destructive',
                                )}
                            >
                                {entry.score}
                            </span>
                            <Button
                                size="icon"
                                variant={
                                    entry.my_vote === -1
                                        ? 'destructive'
                                        : 'ghost'
                                }
                                aria-label="Vote down"
                                aria-pressed={entry.my_vote === -1}
                                onClick={() =>
                                    onVote(entry, entry.my_vote === -1 ? 0 : -1)
                                }
                            >
                                <ChevronDown />
                            </Button>
                        </div>
                    )}

                    {(!onVote || entry.mine) && entry.status === 'queued' && (
                        <span className="w-8 text-center text-sm text-muted-foreground tabular-nums">
                            {entry.score > 0 ? `+${entry.score}` : entry.score}
                        </span>
                    )}

                    {onVeto && entry.status === 'queued' && (
                        <Button
                            size="icon"
                            variant="ghost"
                            aria-label={`Remove ${entry.track.name}`}
                            onClick={() => onVeto(entry)}
                        >
                            <X />
                        </Button>
                    )}
                </li>
            ))}
        </ol>
    );
}
