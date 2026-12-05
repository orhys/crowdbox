import { formatDuration, usePlayerProgress } from '@/hooks/use-live-session';
import type { SessionState } from '@/types/jukebox';
import { TrackArt } from './track-art';

export function NowPlaying({ state }: { state: SessionState }) {
    const player = state.player;
    const progress = usePlayerProgress(player);

    if (!player) {
        return (
            <div className="rounded-xl border p-4 text-sm text-muted-foreground">
                Nothing is playing yet.
            </div>
        );
    }

    const requestedBy =
        state.now_playing?.track.spotify_id === player.track.spotify_id
            ? state.now_playing
            : null;
    const pct = player.track.duration_ms
        ? (progress / player.track.duration_ms) * 100
        : 0;

    return (
        <div className="flex gap-4 rounded-xl border p-4">
            <TrackArt
                src={player.track.image_url}
                alt={player.track.album ?? player.track.name}
                className="size-20"
            />
            <div className="min-w-0 flex-1">
                <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                    {player.is_playing ? 'Now playing' : 'Paused'}
                </p>
                <p className="truncate font-semibold">{player.track.name}</p>
                <p className="truncate text-sm text-muted-foreground">
                    {player.track.artist_names}
                </p>
                {requestedBy && (
                    <p className="truncate text-xs text-muted-foreground">
                        {requestedBy.source === 'engine'
                            ? 'Picked for the room'
                            : `Requested by ${requestedBy.requested_by}`}
                    </p>
                )}
                <div className="mt-2 flex items-center gap-2 text-xs text-muted-foreground tabular-nums">
                    <span>{formatDuration(progress)}</span>
                    <div className="h-1 flex-1 overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full bg-primary transition-[width] duration-1000 ease-linear"
                            style={{ width: `${pct}%` }}
                        />
                    </div>
                    <span>{formatDuration(player.track.duration_ms)}</span>
                </div>
            </div>
        </div>
    );
}
