<?php

use App\Models\CheckIn;
use App\Models\JukeboxSession;
use App\Models\Patron;
use App\Models\User;
use App\Models\Venue;
use App\Services\Jukebox\PatronResolver;
use Illuminate\Support\Str;

function hostSession(array $rules = []): JukeboxSession
{
    $user = User::factory()->create();
    $user->forceFill([
        'spotify_id' => 'host',
        'spotify_name' => 'Host',
        'spotify_access_token' => 'host-token',
        'spotify_refresh_token' => 'host-refresh',
        'spotify_token_expires_at' => now()->addHour(),
    ])->save();

    $venue = $user->venue()->create([
        'name' => 'Test Bar',
        'slug' => 'tbar01',
        ...config('jukebox.defaults'),
        ...$rules,
    ]);

    return $venue->sessions()->create(['started_at' => now()]);
}

function patronIn(JukeboxSession $session, string $name = 'Sam'): Patron
{
    $patron = Patron::create(['token' => (string) Str::uuid(), 'display_name' => $name]);
    CheckIn::create(['jukebox_session_id' => $session->id, 'patron_id' => $patron->id, 'joined_at' => now(), 'last_seen_at' => now()]);

    return $patron;
}

/** @return array<string, mixed> */
function spotifyTrack(string $id, array $artistIds = ['art1'], bool $explicit = false, int $durationMs = 200_000): array
{
    return [
        'type' => 'track',
        'id' => $id,
        'uri' => 'spotify:track:'.$id,
        'name' => 'Song '.$id,
        'duration_ms' => $durationMs,
        'explicit' => $explicit,
        'artists' => array_map(fn ($a) => ['id' => $a, 'name' => 'Artist '.$a], $artistIds),
        'album' => ['name' => 'Album', 'images' => [['url' => 'https://img/large'], ['url' => 'https://img/mid']]],
    ];
}

function asPatron(Patron $patron): array
{
    return [PatronResolver::COOKIE => $patron->token];
}

function venueOf(JukeboxSession $session): Venue
{
    return $session->venue;
}
