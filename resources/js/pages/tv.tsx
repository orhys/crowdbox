import { Head } from '@inertiajs/react';
import { Disc3, Sparkles } from 'lucide-react';
import { TrackArt } from '@/components/jukebox/track-art';
import {
    formatDuration,
    useLiveSession,
    usePlayerProgress,
} from '@/hooks/use-live-session';
import type { SessionState } from '@/types/jukebox';

type Props = {
    venue: { name: string; slug: string };
    joinUrl: string;
    qrSvg: string;
    state: SessionState | null;
};

export default function Tv({ venue, joinUrl, qrSvg, state }: Props) {
    useLiveSession(venue.slug);
    const player = state?.player ?? null;
    const progress = usePlayerProgress(player);
    const nowEntry =
        state?.now_playing &&
        player &&
        state.now_playing.track.spotify_id === player.track.spotify_id
            ? state.now_playing
            : null;
    const upcoming = state
        ? [...state.up_next, ...state.queue].slice(0, 6)
        : [];

    return (
        <>
            <Head title={`${venue.name} · Now playing`} />
            <main className="dark flex h-svh flex-col gap-8 overflow-hidden bg-neutral-950 p-10 text-neutral-100">
                <header className="flex items-center gap-3">
                    <Disc3 className="size-8 text-primary" />
                    <h1 className="text-2xl font-semibold">{venue.name}</h1>
                </header>

                <div className="grid min-h-0 flex-1 grid-cols-[1.4fr_1fr] gap-12">
                    <section className="flex min-h-0 items-center gap-10">
                        {player ? (
                            <>
                                <TrackArt
                                    src={player.track.image_url}
                                    alt={
                                        player.track.album ?? player.track.name
                                    }
                                    className="aspect-square w-2/5 max-w-md rounded-2xl shadow-2xl"
                                />
                                <div className="min-w-0 flex-1 space-y-3">
                                    <p className="text-lg tracking-widest text-neutral-400 uppercase">
                                        {player.is_playing
                                            ? 'Now playing'
                                            : 'Paused'}
                                    </p>
                                    <p className="line-clamp-2 text-5xl leading-tight font-bold">
                                        {player.track.name}
                                    </p>
                                    <p className="truncate text-3xl text-neutral-300">
                                        {player.track.artist_names}
                                    </p>
                                    {nowEntry && (
                                        <p className="text-xl text-neutral-400">
                                            {nowEntry.source === 'engine'
                                                ? 'Picked for the room'
                                                : `Requested by ${nowEntry.requested_by}`}
                                        </p>
                                    )}
                                    <div className="flex items-center gap-3 pt-4 text-lg text-neutral-400 tabular-nums">
                                        <span>{formatDuration(progress)}</span>
                                        <div className="h-1.5 flex-1 overflow-hidden rounded-full bg-neutral-800">
                                            <div
                                                className="h-full bg-primary transition-[width] duration-1000 ease-linear"
                                                style={{
                                                    width: `${(progress / player.track.duration_ms) * 100}%`,
                                                }}
                                            />
                                        </div>
                                        <span>
                                            {formatDuration(
                                                player.track.duration_ms,
                                            )}
                                        </span>
                                    </div>
                                </div>
                            </>
                        ) : (
                            <p className="text-3xl text-neutral-400">
                                {state
                                    ? 'Music starts soon.'
                                    : 'The jukebox is closed.'}
                            </p>
                        )}
                    </section>

                    <section className="flex min-h-0 flex-col justify-center gap-4">
                        <h2 className="text-lg tracking-widest text-neutral-400 uppercase">
                            Up next
                        </h2>
                        {upcoming.length === 0 ? (
                            <p className="text-xl text-neutral-500">
                                Nothing queued. Scan the code to request a song.
                            </p>
                        ) : (
                            <ol className="space-y-4">
                                {upcoming.map((entry) => (
                                    <li
                                        key={entry.id}
                                        className="flex items-center gap-4"
                                    >
                                        <TrackArt
                                            src={entry.track.image_url}
                                            alt={
                                                entry.track.album ??
                                                entry.track.name
                                            }
                                            className="size-16"
                                        />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-xl font-semibold">
                                                {entry.track.name}
                                            </p>
                                            <p className="truncate text-neutral-400">
                                                {entry.track.artists} ·{' '}
                                                {entry.source === 'engine' ? (
                                                    <span className="inline-flex items-center gap-1">
                                                        <Sparkles className="size-4" />{' '}
                                                        for the room
                                                    </span>
                                                ) : (
                                                    entry.requested_by
                                                )}
                                            </p>
                                        </div>
                                        {entry.status === 'queued' &&
                                            entry.score !== 0 && (
                                                <span className="text-lg text-neutral-400 tabular-nums">
                                                    {entry.score > 0
                                                        ? `+${entry.score}`
                                                        : entry.score}
                                                </span>
                                            )}
                                    </li>
                                ))}
                            </ol>
                        )}
                    </section>
                </div>

                <footer className="flex items-center gap-6">
                    <div
                        className="size-36 shrink-0 overflow-hidden rounded-xl bg-white p-2 [&_svg]:h-auto [&_svg]:w-full"
                        dangerouslySetInnerHTML={{ __html: qrSvg }}
                    />
                    <div>
                        <p className="text-3xl font-semibold">
                            Scan to pick the music
                        </p>
                        <p className="text-xl text-neutral-400">{joinUrl}</p>
                    </div>
                    {state && (
                        <p className="ml-auto text-xl text-neutral-400">
                            {state.present_count} in the room
                        </p>
                    )}
                </footer>
            </main>
        </>
    );
}
