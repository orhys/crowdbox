import { Head, router } from '@inertiajs/react';
import { Check, Disc3, Loader2, Search, Users } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { NowPlaying } from '@/components/jukebox/now-playing';
import { QueueList } from '@/components/jukebox/queue-list';
import { TrackArt } from '@/components/jukebox/track-art';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useLiveSession } from '@/hooks/use-live-session';
import { leave, request, search, vote } from '@/routes/room';
import { connect } from '@/routes/room/spotify';
import type { QueueEntry, SearchResult, SessionState } from '@/types/jukebox';

type Props = {
    venue: {
        name: string;
        slug: string;
        max_active_requests: number;
        cooldown_minutes: number;
        allow_explicit: boolean;
    };
    me: {
        name: string;
        taste_connected: boolean;
        request_ready_at: string | null;
    };
    state: SessionState | null;
};

function firstError(errors: Record<string, string>): void {
    const message = Object.values(errors)[0];

    if (message) {
        toast.error(message);
    }
}

export default function Room({ venue, me, state }: Props) {
    useLiveSession(venue.slug);

    const onVote = (entry: QueueEntry, value: -1 | 0 | 1) =>
        router.post(
            vote.url({ venue: venue.slug, item: entry.id }),
            { value },
            { preserveScroll: true, onError: firstError },
        );

    return (
        <>
            <Head title={venue.name} />
            <main className="mx-auto min-h-svh max-w-lg space-y-6 bg-background p-4 pb-16">
                <header className="flex items-center justify-between gap-2">
                    <div className="flex min-w-0 items-center gap-2">
                        <Disc3 className="size-6 shrink-0 text-primary" />
                        <div className="min-w-0">
                            <h1 className="truncate font-semibold">
                                {venue.name}
                            </h1>
                            <p className="text-xs text-muted-foreground">
                                Hi {me.name}
                            </p>
                        </div>
                    </div>
                    {state && (
                        <p className="flex items-center gap-1 text-xs text-muted-foreground">
                            <Users className="size-3.5" />
                            {state.present_count} here
                        </p>
                    )}
                </header>

                {!state ? (
                    <div className="rounded-xl border p-6 text-center text-sm text-muted-foreground">
                        The jukebox is closed right now. This page updates by
                        itself when the night starts.
                    </div>
                ) : (
                    <>
                        <NowPlaying state={state} />

                        <RequestBox
                            slug={venue.slug}
                            paused={state.requests_paused}
                            readyAt={me.request_ready_at}
                        />

                        <section className="space-y-2">
                            <h2 className="text-sm font-semibold">Queue</h2>
                            <QueueList
                                entries={[...state.up_next, ...state.queue]}
                                onVote={onVote}
                                empty="Nothing requested yet. Be the first."
                            />
                            <p className="text-xs text-muted-foreground">
                                Most votes play first. Songs voted down enough
                                are dropped.
                            </p>
                        </section>

                        <TasteCard slug={venue.slug} me={me} state={state} />
                    </>
                )}
            </main>
        </>
    );
}

function RequestBox({
    slug,
    paused,
    readyAt,
}: {
    slug: string;
    paused: boolean;
    readyAt: string | null;
}) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<SearchResult[]>([]);
    const [loading, setLoading] = useState(false);
    const [sending, setSending] = useState<string | null>(null);
    const waitText = useCountdown(readyAt);

    useEffect(() => {
        const q = query.trim();

        if (q.length < 2) {
            setResults([]);

            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            setLoading(true);

            try {
                const res = await fetch(search.url(slug, { query: { q } }), {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                const json = await res.json();

                if (!res.ok) {
                    toast.error(json.message ?? 'Search failed.');
                    setResults([]);
                } else {
                    setResults(json.tracks);
                }
            } catch (e) {
                if ((e as Error).name !== 'AbortError') {
                    toast.error('Search failed. Check your connection.');
                }
            } finally {
                setLoading(false);
            }
        }, 350);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [query, slug]);

    const send = (track: SearchResult) => {
        setSending(track.spotify_id);
        router.post(
            request.url(slug),
            { spotify_track_id: track.spotify_id },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setQuery('');
                    setResults([]);
                },
                onError: firstError,
                onFinish: () => setSending(null),
            },
        );
    };

    if (paused) {
        return (
            <div className="rounded-xl border p-4 text-sm text-muted-foreground">
                Requests are paused by the bar for now.
            </div>
        );
    }

    return (
        <section className="space-y-2">
            <h2 className="text-sm font-semibold">Request a song</h2>
            {waitText && (
                <p className="text-xs text-muted-foreground">
                    You can request again in {waitText}.
                </p>
            )}
            <div className="relative">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    type="search"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    placeholder="Search songs or artists"
                    className="pl-9"
                    aria-label="Search songs or artists"
                />
                {loading && (
                    <Loader2 className="absolute top-1/2 right-3 size-4 -translate-y-1/2 animate-spin text-muted-foreground" />
                )}
            </div>
            {results.length > 0 && (
                <ul className="divide-y rounded-xl border">
                    {results.map((track) => (
                        <li
                            key={track.spotify_id}
                            className="flex items-center gap-3 p-3"
                        >
                            <TrackArt
                                src={track.image_url}
                                alt={track.album ?? track.name}
                                className="size-11"
                            />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">
                                    {track.name}
                                    {track.explicit && (
                                        <span className="ml-1 rounded bg-muted px-1 text-[10px] text-muted-foreground">
                                            E
                                        </span>
                                    )}
                                </p>
                                <p className="truncate text-xs text-muted-foreground">
                                    {track.artist_names}
                                </p>
                            </div>
                            <Button
                                size="sm"
                                disabled={
                                    !track.allowed ||
                                    sending !== null ||
                                    waitText !== null
                                }
                                onClick={() => send(track)}
                            >
                                {sending === track.spotify_id ? (
                                    <Loader2 className="animate-spin" />
                                ) : track.allowed ? (
                                    'Request'
                                ) : (
                                    'Not allowed'
                                )}
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

function TasteCard({
    slug,
    me,
    state,
}: {
    slug: string;
    me: Props['me'];
    state: SessionState;
}) {
    return (
        <section className="space-y-3 rounded-xl border p-4">
            {me.taste_connected ? (
                <>
                    <p className="flex items-center gap-2 text-sm font-medium">
                        <Check className="size-4 text-primary" />
                        Your taste counts toward the room
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {state.taste_count} of {state.present_count} people here
                        are shaping the music when the queue is empty. Crowdbox
                        only reads your top artists and songs; it never plays
                        from your account.
                    </p>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            router.post(
                                leave.url(slug),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        I'm leaving
                    </Button>
                </>
            ) : (
                <>
                    <p className="text-sm font-medium">
                        Let your taste shape the music
                    </p>
                    <p className="text-xs text-muted-foreground">
                        When nobody has requested anything, the jukebox picks
                        songs the people here like. Connect Spotify to count. It
                        only reads your top artists and songs.
                    </p>
                    <Button asChild variant="secondary" size="sm">
                        <a href={connect.url(slug)}>Connect Spotify</a>
                    </Button>
                </>
            )}
        </section>
    );
}

function useCountdown(until: string | null): string | null {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        if (!until) {
            return;
        }

        const id = window.setInterval(() => setNow(Date.now()), 1000);

        return () => window.clearInterval(id);
    }, [until]);

    if (!until) {
        return null;
    }

    const ms = new Date(until).getTime() - now;

    if (ms <= 0) {
        return null;
    }

    const minutes = Math.floor(ms / 60_000);
    const seconds = Math.floor((ms % 60_000) / 1000);

    return minutes > 0 ? `${minutes} min ${seconds}s` : `${seconds}s`;
}
