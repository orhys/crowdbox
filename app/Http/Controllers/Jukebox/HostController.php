<?php

namespace App\Http\Controllers\Jukebox;

use App\Enums\QueueStatus;
use App\Events\SessionUpdated;
use App\Http\Controllers\Controller;
use App\Models\QueueItem;
use App\Models\User;
use App\Models\Venue;
use App\Services\Jukebox\Conductor;
use App\Services\Jukebox\SessionState;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HostController extends Controller
{
    public function show(Request $request, SessionState $state): Response
    {
        $user = $request->user();
        $venue = $this->venueFor($user);

        return Inertia::render('host/index', [
            'venue' => $venue->only(['name', 'slug', 'max_active_requests', 'cooldown_minutes', 'repeat_window_minutes', 'downvote_threshold', 'allow_explicit']),
            'spotify' => ['connected' => $user->hasSpotify(), 'name' => $user->spotify_name],
            'joinUrl' => $venue->joinUrl(),
            'tvUrl' => route('tv.show', $venue),
            'qrSvg' => QrCode::svg($venue->joinUrl()),
            'state' => $state->for($venue->activeSession),
        ]);
    }

    public function updateVenue(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'max_active_requests' => ['required', 'integer', 'min:1', 'max:10'],
            'cooldown_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'repeat_window_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'downvote_threshold' => ['required', 'integer', 'min:1', 'max:50'],
            'allow_explicit' => ['required', 'boolean'],
        ]);

        $venue = $this->venueFor($request->user());
        $venue->update($data);

        if ($venue->activeSession) {
            SessionUpdated::notify($venue->activeSession);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'House rules saved.']);

        return back();
    }

    public function start(Request $request): RedirectResponse
    {
        $venue = $this->venueFor($request->user());
        $venue->sessions()->whereNull('ended_at')->update(['ended_at' => now()]);
        $session = $venue->sessions()->create(['started_at' => now()]);

        SessionUpdated::notify($session);

        return back();
    }

    public function end(Request $request): RedirectResponse
    {
        $venue = $this->venueFor($request->user());

        if ($session = $venue->activeSession) {
            $session->update(['ended_at' => now()]);
            $session->queueItems()->where('status', QueueStatus::Queued)
                ->update(['status' => QueueStatus::Removed, 'removed_reason' => 'session_ended']);
            SessionUpdated::notify($session);
        }

        return back();
    }

    public function togglePause(Request $request): RedirectResponse
    {
        $session = $this->venueFor($request->user())->activeSession;
        abort_if($session === null, 404);

        $session->update(['requests_paused' => ! $session->requests_paused]);
        SessionUpdated::notify($session);

        return back();
    }

    public function veto(Request $request, QueueItem $item): RedirectResponse
    {
        $session = $this->venueFor($request->user())->activeSession;
        abort_unless($session !== null && $item->jukebox_session_id === $session->id, 404);

        if ($item->status === QueueStatus::Queued) {
            $item->update(['status' => QueueStatus::Removed, 'removed_reason' => 'vetoed', 'ended_at' => now()]);
            SessionUpdated::notify($session);
        }

        return back();
    }

    public function sync(Request $request, Conductor $conductor): RedirectResponse
    {
        if ($session = $this->venueFor($request->user())->activeSession) {
            $conductor->tick($session);
        }

        return back();
    }

    private function venueFor(User $user): Venue
    {
        return $user->venue()->first() ?? $user->venue()->create([
            'name' => Str::of($user->name)->before(' ')->append("'s place")->toString(),
            'slug' => Str::lower(Str::random(6)),
            ...config('jukebox.defaults'),
        ]);
    }
}
