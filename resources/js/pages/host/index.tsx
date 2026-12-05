import { Form, Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Copy,
    ExternalLink,
    Pause,
    Play,
    RefreshCw,
    Square,
    Users,
} from 'lucide-react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { NowPlaying } from '@/components/jukebox/now-playing';
import { QueueList } from '@/components/jukebox/queue-list';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useLiveSession } from '@/hooks/use-live-session';
import { show } from '@/routes/host';
import { veto } from '@/routes/host/queue';
import { end, pause, start, sync } from '@/routes/host/session';
import { connect } from '@/routes/host/spotify';
import { update } from '@/routes/host/venue';
import type { SessionState } from '@/types/jukebox';

type Venue = {
    name: string;
    slug: string;
    max_active_requests: number;
    cooldown_minutes: number;
    repeat_window_minutes: number;
    downvote_threshold: number;
    allow_explicit: boolean;
};

type Props = {
    venue: Venue;
    spotify: { connected: boolean; name: string | null };
    joinUrl: string;
    tvUrl: string;
    qrSvg: string;
    state: SessionState | null;
};

const post = (url: string, method: 'post' | 'delete' = 'post') =>
    router.visit(url, { method, preserveScroll: true });

export default function Host({
    venue,
    spotify,
    joinUrl,
    tvUrl,
    qrSvg,
    state,
}: Props) {
    useLiveSession(venue.slug);

    return (
        <>
            <Head title="Jukebox" />
            <div className="grid gap-4 p-4 lg:grid-cols-[1fr_320px]">
                <div className="space-y-4">
                    {!spotify.connected ? (
                        <Card>
                            <CardHeader>
                                <CardTitle>Connect your Spotify</CardTitle>
                                <CardDescription>
                                    Phase 1 plays through your own Spotify
                                    Premium account, on whatever device is
                                    active (speaker, laptop or phone).
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <Button asChild>
                                    <a href={connect.url()}>Connect Spotify</a>
                                </Button>
                            </CardContent>
                        </Card>
                    ) : (
                        <NightCard spotifyName={spotify.name} state={state} />
                    )}

                    {state && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Queue</CardTitle>
                                <CardDescription>
                                    Remove anything you don't want played. Songs
                                    already handed to Spotify can only be
                                    skipped in Spotify.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <QueueList
                                    entries={[...state.up_next, ...state.queue]}
                                    onVeto={(entry) =>
                                        post(veto.url(entry.id), 'delete')
                                    }
                                    empty="No requests yet. When the queue is empty, the room's taste picks the next song; with no taste data, Spotify keeps playing your own music."
                                />
                            </CardContent>
                        </Card>
                    )}

                    <RulesCard venue={venue} />
                </div>

                <div className="space-y-4">
                    <Card>
                        <CardHeader>
                            <CardTitle>Join code</CardTitle>
                            <CardDescription>
                                Guests scan this to join. Put it on tables or
                                open the TV screen.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <div
                                className="mx-auto w-48 overflow-hidden rounded-lg bg-white p-2 [&_svg]:h-auto [&_svg]:w-full"
                                dangerouslySetInnerHTML={{ __html: qrSvg }}
                            />
                            <div className="flex gap-2">
                                <Input
                                    readOnly
                                    value={joinUrl}
                                    className="text-xs"
                                />
                                <Button
                                    size="icon"
                                    variant="outline"
                                    aria-label="Copy join link"
                                    onClick={() => {
                                        void navigator.clipboard.writeText(
                                            joinUrl,
                                        );
                                        toast.success('Join link copied.');
                                    }}
                                >
                                    <Copy />
                                </Button>
                            </div>
                            {joinUrl.includes('127.0.0.1') ||
                            joinUrl.includes('localhost') ? (
                                <p className="text-xs text-muted-foreground">
                                    Phones can't reach 127.0.0.1. Set
                                    JUKEBOX_PUBLIC_URL to this Mac's Wi-Fi
                                    address so the QR code works.
                                </p>
                            ) : null}
                            <Button
                                asChild
                                variant="outline"
                                className="w-full"
                            >
                                <a
                                    href={tvUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Open TV screen <ExternalLink />
                                </a>
                            </Button>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

function NightCard({
    spotifyName,
    state,
}: {
    spotifyName: string | null;
    state: SessionState | null;
}) {
    if (!state) {
        return (
            <Card>
                <CardHeader>
                    <CardTitle>Start the night</CardTitle>
                    <CardDescription>
                        Playing through {spotifyName}'s Spotify. Open Spotify on
                        the device you want to use, then start.{' '}
                        <a href={connect.url()} className="underline">
                            Switch account
                        </a>
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <Button onClick={() => post(start.url())}>
                        <Play /> Start the night
                    </Button>
                </CardContent>
            </Card>
        );
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center justify-between gap-2">
                    <span>Tonight</span>
                    <span className="flex items-center gap-1 text-sm font-normal text-muted-foreground">
                        <Users className="size-4" /> {state.present_count} here
                        · {state.taste_count} sharing taste
                    </span>
                </CardTitle>
                <CardDescription>
                    {state.player?.device
                        ? `Playing on ${state.player.device} via ${spotifyName}'s Spotify.`
                        : `Using ${spotifyName}'s Spotify.`}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {state.player_error && (
                    <div className="flex gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm">
                        <AlertTriangle className="size-4 shrink-0 text-amber-600" />
                        <span>{state.player_error}</span>
                    </div>
                )}
                <NowPlaying state={state} />
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" onClick={() => post(pause.url())}>
                        {state.requests_paused ? <Play /> : <Pause />}
                        {state.requests_paused
                            ? 'Resume requests'
                            : 'Pause requests'}
                    </Button>
                    <Button variant="outline" onClick={() => post(sync.url())}>
                        <RefreshCw /> Sync with Spotify
                    </Button>
                    <Button
                        variant="destructive"
                        onClick={() => post(end.url(), 'delete')}
                    >
                        <Square /> End the night
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

function RulesCard({ venue }: { venue: Venue }) {
    const fields: {
        name: keyof Venue;
        label: string;
        hint: string;
        max: number;
        min: number;
    }[] = [
        {
            name: 'max_active_requests',
            label: 'Songs in the queue per person',
            hint: 'At a time',
            min: 1,
            max: 10,
        },
        {
            name: 'cooldown_minutes',
            label: 'Cooldown between requests',
            hint: 'Minutes',
            min: 0,
            max: 240,
        },
        {
            name: 'repeat_window_minutes',
            label: 'No repeats within',
            hint: 'Minutes',
            min: 0,
            max: 1440,
        },
        {
            name: 'downvote_threshold',
            label: 'Net downvotes to drop a song',
            hint: 'Votes',
            min: 1,
            max: 50,
        },
    ];

    return (
        <Card>
            <CardHeader>
                <CardTitle>House rules</CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    transform={(data) => ({
                        ...data,
                        allow_explicit:
                            data.allow_explicit === 'on' ||
                            data.allow_explicit === true,
                    })}
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="name">Venue name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={venue.name}
                                    required
                                    maxLength={80}
                                />
                                <InputError message={errors.name} />
                            </div>
                            {fields.map((f) => (
                                <div key={f.name} className="grid gap-2">
                                    <Label htmlFor={f.name}>{f.label}</Label>
                                    <Input
                                        id={f.name}
                                        name={f.name}
                                        type="number"
                                        min={f.min}
                                        max={f.max}
                                        defaultValue={String(venue[f.name])}
                                        required
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        {f.hint}
                                    </p>
                                    <InputError message={errors[f.name]} />
                                </div>
                            ))}
                            <div className="flex items-center gap-2 sm:col-span-2">
                                <Checkbox
                                    id="allow_explicit"
                                    name="allow_explicit"
                                    defaultChecked={venue.allow_explicit}
                                />
                                <Label htmlFor="allow_explicit">
                                    Allow explicit songs
                                </Label>
                            </div>
                            <div className="sm:col-span-2">
                                <Button disabled={processing}>
                                    Save rules
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

Host.layout = {
    breadcrumbs: [{ title: 'Jukebox', href: show() }],
};
