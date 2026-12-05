<?php

use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Models\QueueItem;
use App\Models\Track;
use App\Services\Jukebox\Conductor;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/helpers.php';

function fakePlayer(?array $item, int $progressMs = 0, bool $playing = true): void
{
    Http::fake([
        'api.spotify.com/v1/me/player/queue*' => Http::response(null, 204),
        'api.spotify.com/v1/me/player/play' => Http::response(null, 204),
        'api.spotify.com/v1/me/player' => $item === null && $progressMs === -1
            ? Http::response(null, 204)
            : Http::response(['item' => $item, 'progress_ms' => $progressMs, 'is_playing' => $playing, 'device' => ['name' => 'Kitchen']]),
    ]);
}

function queued($session, string $id, int $score = 0): QueueItem
{
    return $session->queueItems()->create([
        'track_id' => Track::fromSpotify(spotifyTrack($id))->id,
        'source' => QueueSource::Request,
        'status' => QueueStatus::Queued,
        'score' => $score,
    ]);
}

it('sends the top request to Spotify when the current song is nearly over', function () {
    $session = hostSession();
    queued($session, 'low', 0);
    $top = queued($session, 'top', 2);
    fakePlayer(spotifyTrack('current', durationMs: 200_000), progressMs: 190_000);

    app(Conductor::class)->tick($session);

    Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_contains(urldecode($r->url()), 'uri=spotify:track:top'));
    expect($top->fresh()->status)->toBe(QueueStatus::Sent)
        ->and($session->fresh()->player['device'])->toBe('Kitchen');
});

it('waits while plenty of the current song is left', function () {
    $session = hostSession();
    $item = queued($session, 'next');
    fakePlayer(spotifyTrack('current', durationMs: 200_000), progressMs: 60_000);

    app(Conductor::class)->tick($session);

    Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
    expect($item->fresh()->status)->toBe(QueueStatus::Queued);
});

it('sends only one track ahead', function () {
    $session = hostSession();
    queued($session, 'a')->update(['status' => QueueStatus::Sent, 'sent_at' => now()]);
    $b = queued($session, 'b');
    fakePlayer(spotifyTrack('current'), progressMs: 199_000);

    app(Conductor::class)->tick($session);

    Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
    expect($b->fresh()->status)->toBe(QueueStatus::Queued);
});

it('marks a sent track playing when Spotify reaches it, and the previous one played', function () {
    $session = hostSession();
    $old = queued($session, 'old');
    $old->update(['status' => QueueStatus::Playing, 'started_at' => now()->subMinutes(3)]);
    $sent = queued($session, 'new');
    $sent->update(['status' => QueueStatus::Sent, 'sent_at' => now()->subSeconds(20)]);
    fakePlayer(spotifyTrack('new'), progressMs: 2_000);

    app(Conductor::class)->tick($session);

    expect($old->fresh()->status)->toBe(QueueStatus::Played)
        ->and($sent->fresh()->status)->toBe(QueueStatus::Playing);
});

it('starts playback directly when the device is idle', function () {
    $session = hostSession();
    $item = queued($session, 'first');
    fakePlayer(null, progressMs: 0, playing: false);

    app(Conductor::class)->tick($session);

    Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['uris'] === ['spotify:track:first']);
    expect($item->fresh()->status)->toBe(QueueStatus::Playing);
});

it('leaves a paused player alone', function () {
    $session = hostSession();
    $item = queued($session, 'next');
    fakePlayer(spotifyTrack('current'), progressMs: 199_000, playing: false);

    app(Conductor::class)->tick($session);

    expect($item->fresh()->status)->toBe(QueueStatus::Queued);
});

it('tells the host when Spotify has no active device', function () {
    $session = hostSession();
    fakePlayer(null, progressMs: -1);

    app(Conductor::class)->tick($session);

    expect($session->fresh()->player_error)->toContain('no active device');
});

it('fills an empty queue with the song the room likes most', function () {
    config(['jukebox.engine_pool' => 1]);
    $session = hostSession();

    $shared = spotifyTrack('shared', ['artX']);
    patronIn($session, 'A')->tasteProfile()->create(['top_artists' => [['id' => 'artX', 'name' => 'X']], 'top_tracks' => [$shared, spotifyTrack('onlyA', ['artA'])], 'refreshed_at' => now()]);
    patronIn($session, 'B')->tasteProfile()->create(['top_artists' => [['id' => 'artX', 'name' => 'X']], 'top_tracks' => [$shared], 'refreshed_at' => now()]);

    fakePlayer(spotifyTrack('current'), progressMs: 199_000);

    app(Conductor::class)->tick($session);

    $picked = $session->queueItems()->where('source', QueueSource::Engine)->sole();
    expect($picked->track->spotify_id)->toBe('shared')
        ->and($picked->status)->toBe(QueueStatus::Sent);
});

it('ignores the taste of patrons who left', function () {
    $session = hostSession();
    $gone = patronIn($session, 'Gone');
    $gone->tasteProfile()->create(['top_artists' => [], 'top_tracks' => [spotifyTrack('theirs')], 'refreshed_at' => now()]);
    $session->checkIns()->update(['left_at' => now()]);

    fakePlayer(spotifyTrack('current'), progressMs: 199_000);
    app(Conductor::class)->tick($session);

    expect($session->queueItems()->count())->toBe(0);
});

it('does not repeat a song played within the window', function () {
    config(['jukebox.engine_pool' => 1]);
    $session = hostSession(['repeat_window_minutes' => 60]);
    patronIn($session)->tasteProfile()->create(['top_artists' => [], 'top_tracks' => [spotifyTrack('again')], 'refreshed_at' => now()]);
    queued($session, 'again')->update(['status' => QueueStatus::Played, 'started_at' => now()->subMinutes(10)]);

    fakePlayer(spotifyTrack('current'), progressMs: 199_000);
    app(Conductor::class)->tick($session);

    expect($session->queueItems()->where('source', QueueSource::Engine)->count())->toBe(0);
});
