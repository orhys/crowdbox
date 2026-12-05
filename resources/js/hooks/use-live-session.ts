import { router, usePoll } from '@inertiajs/react';
import { useEchoPublic } from '@laravel/echo-react';
import { useEffect, useState } from 'react';
import type { PlayerState } from '@/types/jukebox';

const LIVE_PROPS = ['state', 'me'];

/**
 * Reload the session whenever the venue's channel says it changed.
 * A slow poll covers phones whose WebSocket cannot connect.
 */
export function useLiveSession(slug: string): void {
    useEchoPublic(`venue.${slug}`, '.session.updated', () => {
        router.reload({ only: LIVE_PROPS });
    });

    usePoll(15_000, { only: LIVE_PROPS }, { keepAlive: true });
}

/** Spotify's progress, ticking forward locally between updates. */
export function usePlayerProgress(player: PlayerState | null): number {
    // Start from the snapshot's own time so the server-rendered HTML and the
    // first browser render agree; the clock starts ticking after hydration.
    const [now, setNow] = useState(() => player?.fetched_at ?? 0);

    useEffect(() => {
        if (!player?.is_playing) {
            return;
        }

        const tick = () => setNow(Date.now());
        const first = window.setTimeout(tick, 0);
        const id = window.setInterval(tick, 1000);

        return () => {
            window.clearTimeout(first);
            window.clearInterval(id);
        };
    }, [player]);

    if (!player) {
        return 0;
    }

    const elapsed = player.is_playing
        ? Math.max(0, now - player.fetched_at)
        : 0;

    return Math.min(player.track.duration_ms, player.progress_ms + elapsed);
}

export function formatDuration(ms: number): string {
    const total = Math.floor(ms / 1000);

    return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
}
