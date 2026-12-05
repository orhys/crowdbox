<?php

namespace App\Http\Controllers\Jukebox;

use App\Events\SessionUpdated;
use App\Http\Controllers\Controller;
use App\Models\Venue;
use App\Services\Jukebox\PatronResolver;
use App\Services\Spotify\SpotifyClient;
use App\Services\Spotify\SpotifyException;
use App\Services\Spotify\SpotifyOAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * One Spotify callback for both roles:
 * the host connects to play music, a patron connects to share taste.
 */
class SpotifyAuthController extends Controller
{
    public function __construct(private SpotifyOAuth $oauth) {}

    public function connectHost(Request $request): RedirectResponse
    {
        return $this->redirect($request, SpotifyOAuth::HOST_SCOPES, ['role' => 'host']);
    }

    public function connectPatron(Request $request, Venue $venue, PatronResolver $patrons): RedirectResponse
    {
        $patron = $patrons->current($request) ?? abort(403, 'Join the room first.');

        return $this->redirect($request, SpotifyOAuth::PATRON_SCOPES, ['role' => 'patron', 'venue' => $venue->slug, 'patron' => $patron->id]);
    }

    public function callback(Request $request, PatronResolver $patrons): RedirectResponse
    {
        $pending = $request->session()->pull('spotify_oauth');

        if (! is_array($pending) || ! hash_equals($pending['state'], (string) $request->query('state'))) {
            abort(419, 'Spotify sign-in expired. Try again.');
        }

        $back = $pending['role'] === 'host' ? route('host.show') : route('room.show', $pending['venue']);

        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->fail($back, $request->query('error') === 'access_denied' ? 'Spotify connection cancelled.' : 'Spotify did not return a sign-in code.');
        }

        try {
            $tokens = $this->oauth->exchangeCode((string) $request->query('code'));
            $client = SpotifyClient::withToken($tokens['access_token']);
            $me = $client->me();

            if ($pending['role'] === 'host') {
                $user = $request->user() ?? abort(403);
                $user->forceFill([
                    'spotify_id' => $me['id'],
                    'spotify_name' => $me['display_name'] ?? $me['id'],
                    'spotify_access_token' => $tokens['access_token'],
                    'spotify_refresh_token' => $tokens['refresh_token'] ?? null,
                    'spotify_token_expires_at' => now()->addSeconds($tokens['expires_in']),
                ])->save();

                return $this->ok($back, 'Spotify connected. Music will play on '.($me['display_name'] ?? 'your account').'\'s active device.');
            }

            $patron = $patrons->current($request);
            abort_unless($patron !== null && $patron->id === $pending['patron'], 403);

            // Read taste once; patron tokens are not kept.
            $artists = array_map(fn (array $a) => ['id' => $a['id'], 'name' => $a['name']], $client->topArtists());
            $tracks = array_map(fn (array $t) => [
                ...Arr::only($t, ['id', 'uri', 'name', 'duration_ms', 'explicit']),
                'artists' => array_map(fn (array $a) => Arr::only($a, ['id', 'name']), $t['artists'] ?? []),
                'album' => ['name' => $t['album']['name'] ?? null, 'images' => array_slice($t['album']['images'] ?? [], 0, 2)],
            ], $client->topTracks());

            $patron->update(['spotify_id' => $me['id']]);
            $patron->tasteProfile()->updateOrCreate([], [
                'top_artists' => $artists,
                'top_tracks' => $tracks,
                'refreshed_at' => now(),
            ]);

            if ($session = Venue::where('slug', $pending['venue'])->first()?->activeSession) {
                SessionUpdated::notify($session);
            }

            return $this->ok($back, count($tracks) > 0
                ? 'Your taste now counts toward the room.'
                : 'Connected, but Spotify has no listening history for you yet.');
        } catch (SpotifyException $e) {
            return $this->fail($back, $e->friendly());
        }
    }

    /**
     * @param  list<string>  $scopes
     * @param  array<string, mixed>  $context
     */
    private function redirect(Request $request, array $scopes, array $context): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('spotify_oauth', ['state' => $state, ...$context]);

        return redirect()->away($this->oauth->authorizeUrl($scopes, $state));
    }

    private function ok(string $to, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return redirect($to);
    }

    private function fail(string $to, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return redirect($to);
    }
}
