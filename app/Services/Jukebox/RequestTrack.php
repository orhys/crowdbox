<?php

namespace App\Services\Jukebox;

use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Events\SessionUpdated;
use App\Models\JukeboxSession;
use App\Models\Patron;
use App\Models\QueueItem;
use App\Models\Track;
use App\Services\Spotify\SpotifyClient;
use Illuminate\Validation\ValidationException;

/**
 * A patron asks for a song. Enforces the venue's house rules.
 */
class RequestTrack
{
    public function handle(JukeboxSession $session, Patron $patron, string $spotifyTrackId): QueueItem
    {
        $venue = $session->venue;

        $this->ensure($session->isActive(), 'The jukebox is closed right now.');
        $this->ensure(! $session->requests_paused, 'Requests are paused by the bar.');

        $mine = $session->queueItems()->where('patron_id', $patron->id)->where('source', QueueSource::Request);

        $active = (clone $mine)->whereIn('status', [QueueStatus::Queued, QueueStatus::Sent])->count();
        $this->ensure($active < $venue->max_active_requests, $venue->max_active_requests === 1
            ? 'You already have a song in the queue. Wait until it plays.'
            : "You already have {$active} songs in the queue.");

        $last = (clone $mine)->where('status', '!=', QueueStatus::Removed)->latest('created_at')->first();
        if ($last !== null) {
            $ready = $last->created_at->copy()->addMinutes($venue->cooldown_minutes);
            $this->ensure($ready->isPast(), 'You can request again '.$ready->diffForHumans().'.');
        }

        $track = Track::where('spotify_id', $spotifyTrackId)->first()
            ?? Track::fromSpotify(SpotifyClient::forUser($venue->user)->track($spotifyTrackId));

        $this->ensure($venue->allow_explicit || ! $track->explicit, 'This venue does not play explicit songs.');

        $alreadyUp = $session->queueItems()->where('track_id', $track->id)->whereIn('status', QueueStatus::live())->exists();
        $this->ensure(! $alreadyUp, 'That song is already in the queue. Vote it up instead.');

        $recentlyPlayed = $session->queueItems()->where('track_id', $track->id)
            ->where('started_at', '>=', now()->subMinutes($venue->repeat_window_minutes))->exists();
        $this->ensure(! $recentlyPlayed, 'That song played recently. Try another.');

        $item = $session->queueItems()->create([
            'track_id' => $track->id,
            'patron_id' => $patron->id,
            'source' => QueueSource::Request,
            'status' => QueueStatus::Queued,
        ]);

        SessionUpdated::notify($session);

        return $item;
    }

    private function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['request' => $message]);
        }
    }
}
