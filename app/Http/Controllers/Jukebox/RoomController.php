<?php

namespace App\Http\Controllers\Jukebox;

use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Http\Controllers\Controller;
use App\Models\JukeboxSession;
use App\Models\Patron;
use App\Models\QueueItem;
use App\Models\Track;
use App\Models\Venue;
use App\Services\Jukebox\CastVote;
use App\Services\Jukebox\PatronResolver;
use App\Services\Jukebox\RequestTrack;
use App\Services\Jukebox\SessionState;
use App\Services\Spotify\SpotifyClient;
use App\Services\Spotify\SpotifyException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What a patron sees after scanning the QR code.
 */
class RoomController extends Controller
{
    public function __construct(private PatronResolver $patrons) {}

    public function show(Request $request, Venue $venue, SessionState $state): Response
    {
        $patron = $this->patrons->current($request);

        if ($patron === null) {
            return Inertia::render('room/join', ['venue' => $venue->only(['name', 'slug'])]);
        }

        $session = $venue->activeSession;
        if ($session !== null) {
            $this->patrons->checkIn($session, $patron);
        }

        return Inertia::render('room/show', [
            'venue' => $venue->only(['name', 'slug', 'max_active_requests', 'cooldown_minutes', 'allow_explicit']),
            'me' => $this->me($patron, $session),
            'state' => $state->for($session, $patron),
        ]);
    }

    public function join(Request $request, Venue $venue): RedirectResponse
    {
        $data = $request->validate(['display_name' => ['required', 'string', 'max:40']]);

        $this->patrons->create(trim($data['display_name']));

        return to_route('room.show', $venue);
    }

    public function search(Request $request, Venue $venue): JsonResponse
    {
        $this->patron($request);
        $q = trim((string) $request->query('q'));

        if (mb_strlen($q) < 2) {
            return response()->json(['tracks' => []]);
        }

        try {
            $tracks = SpotifyClient::forUser($venue->user)->searchTracks($q);
        } catch (SpotifyException $e) {
            return response()->json(['message' => $e->friendly()], 422);
        }

        return response()->json([
            'tracks' => array_map(fn (array $t) => [
                ...Track::attributesFromSpotify($t),
                'allowed' => $venue->allow_explicit || ! ($t['explicit'] ?? false),
            ], $tracks),
        ]);
    }

    public function request(Request $request, Venue $venue, RequestTrack $action): RedirectResponse
    {
        $patron = $this->patron($request);
        $data = $request->validate(['spotify_track_id' => ['required', 'string', 'max:64']]);

        try {
            $item = $action->handle($this->session($venue), $patron, $data['spotify_track_id']);
        } catch (SpotifyException $e) {
            return back()->withErrors(['request' => $e->friendly()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Requested {$item->track->name}."]);

        return back();
    }

    public function vote(Request $request, Venue $venue, QueueItem $item, CastVote $action): RedirectResponse
    {
        $patron = $this->patron($request);
        abort_unless($item->jukebox_session_id === $this->session($venue)->id, 404);

        $data = $request->validate(['value' => ['required', 'integer', 'in:-1,0,1']]);
        $action->handle($item, $patron, (int) $data['value']);

        return back();
    }

    public function leave(Request $request, Venue $venue): RedirectResponse
    {
        $patron = $this->patron($request);

        if ($session = $venue->activeSession) {
            $session->checkIns()->where('patron_id', $patron->id)->update(['left_at' => now()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Your taste no longer counts toward the room. Scan again to rejoin.']);

        return back();
    }

    /** @return array<string, mixed> */
    private function me(Patron $patron, ?JukeboxSession $session): array
    {
        $readyAt = null;
        if ($session !== null) {
            $last = $session->queueItems()->where('patron_id', $patron->id)
                ->where('source', QueueSource::Request)
                ->where('status', '!=', QueueStatus::Removed)
                ->latest('created_at')->first();
            $ready = $last?->created_at->copy()->addMinutes($session->venue->cooldown_minutes);
            $readyAt = $ready?->isFuture() ? $ready->toIso8601String() : null;
        }

        return [
            'name' => $patron->display_name,
            'taste_connected' => $patron->tasteProfile()->exists(),
            'request_ready_at' => $readyAt,
        ];
    }

    private function patron(Request $request): Patron
    {
        return $this->patrons->current($request) ?? abort(403, 'Join the room first.');
    }

    private function session(Venue $venue): JukeboxSession
    {
        return $venue->activeSession ?? abort(409, 'The jukebox is closed right now.');
    }
}
