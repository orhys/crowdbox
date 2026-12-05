<?php

namespace App\Services\Jukebox;

use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Events\SessionUpdated;
use App\Models\JukeboxSession;
use App\Models\QueueItem;
use App\Models\Track;
use App\Services\Spotify\SpotifyClient;
use App\Services\Spotify\SpotifyException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Keeps the host's Spotify in step with the Crowdbox queue.
 *
 * Runs every few seconds. Spotify's own queue cannot be reordered or trimmed,
 * so Crowdbox hands over one track at a time, shortly before the current one
 * ends. Until then a request can still be voted off or vetoed.
 */
class Conductor
{
    public function __construct(private TasteBlender $blender) {}

    public function tick(JukeboxSession $session): void
    {
        Cache::lock('conductor:'.$session->id, 10)->get(fn () => $this->run($session));
    }

    private function run(JukeboxSession $session): void
    {
        $session->refresh();
        if (! $session->isActive()) {
            return;
        }

        $before = $this->fingerprint($session);

        try {
            $client = SpotifyClient::forUser($session->venue->user);
            $state = $client->playerState();

            if ($state === null) {
                throw new SpotifyException('No active device', 404, 'NO_ACTIVE_DEVICE');
            }

            $this->reconcile($session, $state);
            $this->feed($session, $client, $state);
            $session->player_error = null;
        } catch (SpotifyException $e) {
            $session->player_error = $e->friendly();
            if ($e->status === 404) {
                $session->player = null;
            }
        }

        $session->save();

        if ($this->fingerprint($session) !== $before) {
            SessionUpdated::notify($session);
        }
    }

    /**
     * Update queue statuses from what Spotify is actually playing.
     *
     * @param  array<string, mixed>  $state
     */
    private function reconcile(JukeboxSession $session, array $state): void
    {
        $item = ($state['item']['type'] ?? null) === 'track' ? $state['item'] : null;
        $currentId = $item['id'] ?? null;

        $session->player = $item === null ? null : [
            'track' => Arr::only(Track::attributesFromSpotify($item), ['spotify_id', 'name', 'artist_names', 'album', 'image_url', 'duration_ms']),
            'progress_ms' => (int) ($state['progress_ms'] ?? 0),
            'is_playing' => (bool) ($state['is_playing'] ?? false),
            'device' => $state['device']['name'] ?? null,
            'fetched_at' => now()->getTimestampMs(),
        ];

        $playing = $session->queueItems()->where('status', QueueStatus::Playing)->with('track')->get();
        foreach ($playing as $done) {
            if ($done->track->spotify_id !== $currentId) {
                $done->update(['status' => QueueStatus::Played, 'ended_at' => now()]);
            }
        }

        $sent = $session->queueItems()->where('status', QueueStatus::Sent)->with('track')->oldest('sent_at')->get();
        foreach ($sent as $next) {
            if ($next->track->spotify_id === $currentId) {
                $next->update(['status' => QueueStatus::Playing, 'started_at' => now()]);
            } elseif ($next->sent_at !== null && $next->sent_at->lt(now()->subMilliseconds($next->track->duration_ms + 15 * 60 * 1000))) {
                // Skipped past in Spotify or lost; stop waiting for it.
                $next->update(['status' => QueueStatus::Removed, 'removed_reason' => 'missed', 'ended_at' => now()]);
            }
        }
    }

    /**
     * Hand the next track to Spotify when the current one is nearly over.
     *
     * @param  array<string, mixed>  $state
     */
    private function feed(JukeboxSession $session, SpotifyClient $client, array $state): void
    {
        if ($session->queueItems()->where('status', QueueStatus::Sent)->exists()) {
            return; // Spotify already has our next track.
        }

        $hasTrack = ($state['item'] ?? null) !== null;
        $isPlaying = (bool) ($state['is_playing'] ?? false);

        if ($hasTrack && ! $isPlaying) {
            return; // The host paused; leave it alone.
        }

        if ($hasTrack) {
            $remainingMs = (int) ($state['item']['duration_ms'] ?? 0) - (int) ($state['progress_ms'] ?? 0);
            if ($remainingMs > (int) config('jukebox.queue_ahead_seconds') * 1000) {
                return;
            }
        }

        $next = $session->upNext()->with('track')->first() ?? $this->enginePick($session);
        if ($next === null) {
            return; // Nothing requested and no taste data: Spotify keeps playing the host's music.
        }

        if ($hasTrack) {
            $client->addToQueue($next->track->uri);
            $next->update(['status' => QueueStatus::Sent, 'sent_at' => now()]);
        } else {
            $client->play($next->track->uri);
            $next->update(['status' => QueueStatus::Playing, 'sent_at' => now(), 'started_at' => now()]);
        }
    }

    private function enginePick(JukeboxSession $session): ?QueueItem
    {
        $track = $this->blender->pick($session);

        return $track === null ? null : $session->queueItems()->create([
            'track_id' => $track->id,
            'source' => QueueSource::Engine,
            'status' => QueueStatus::Queued,
        ])->load('track');
    }

    /** What clients display, minus the ever-changing progress. */
    private function fingerprint(JukeboxSession $session): string
    {
        return md5(json_encode([
            $session->player['track']['spotify_id'] ?? null,
            $session->player['is_playing'] ?? null,
            $session->player_error,
            $session->queueItems()->whereIn('status', QueueStatus::live())->pluck('status', 'id'),
        ], JSON_THROW_ON_ERROR));
    }
}
