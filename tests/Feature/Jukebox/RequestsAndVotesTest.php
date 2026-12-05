<?php

use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Models\Track;
use App\Models\User;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    Http::fake([
        'api.spotify.com/v1/tracks/*' => function ($request) {
            $id = basename(parse_url($request->url(), PHP_URL_PATH));

            return Http::response(spotifyTrack($id, explicit: $id === 'rude'));
        },
    ]);
});

it('queues a patron request', function () {
    $session = hostSession();
    $patron = patronIn($session);

    $this->withCookies(asPatron($patron))
        ->post('/j/tbar01/requests', ['spotify_track_id' => 'abc'])
        ->assertSessionHasNoErrors();

    $item = $session->queueItems()->sole();
    expect($item->status)->toBe(QueueStatus::Queued)
        ->and($item->source)->toBe(QueueSource::Request)
        ->and($item->patron_id)->toBe($patron->id)
        ->and($item->track->name)->toBe('Song abc');
});

it('allows one active request per patron', function () {
    $session = hostSession();
    $patron = patronIn($session);

    $this->withCookies(asPatron($patron))->post('/j/tbar01/requests', ['spotify_track_id' => 'one']);
    $this->withCookies(asPatron($patron))->post('/j/tbar01/requests', ['spotify_track_id' => 'two'])
        ->assertSessionHasErrors(['request' => 'You already have a song in the queue. Wait until it plays.']);
});

it('enforces the cooldown after a request has played', function () {
    $session = hostSession(['cooldown_minutes' => 10]);
    $patron = patronIn($session);

    $this->withCookies(asPatron($patron))->post('/j/tbar01/requests', ['spotify_track_id' => 'one']);
    $session->queueItems()->update(['status' => QueueStatus::Played]);

    $this->withCookies(asPatron($patron))->post('/j/tbar01/requests', ['spotify_track_id' => 'two'])
        ->assertSessionHasErrors('request');

    $this->travel(11)->minutes();
    $this->withCookies(asPatron($patron))->post('/j/tbar01/requests', ['spotify_track_id' => 'two'])
        ->assertSessionHasNoErrors();
});

it('refuses explicit songs when the venue does not allow them', function () {
    $session = hostSession(['allow_explicit' => false]);

    $this->withCookies(asPatron(patronIn($session)))->post('/j/tbar01/requests', ['spotify_track_id' => 'rude'])
        ->assertSessionHasErrors(['request' => 'This venue does not play explicit songs.']);
});

it('refuses a song that is already queued', function () {
    $session = hostSession();

    $this->withCookies(asPatron(patronIn($session, 'A')))->post('/j/tbar01/requests', ['spotify_track_id' => 'same']);
    $this->withCookies(asPatron(patronIn($session, 'B')))->post('/j/tbar01/requests', ['spotify_track_id' => 'same'])
        ->assertSessionHasErrors(['request' => 'That song is already in the queue. Vote it up instead.']);
});

it('refuses requests while paused', function () {
    $session = hostSession();
    $session->update(['requests_paused' => true]);

    $this->withCookies(asPatron(patronIn($session)))->post('/j/tbar01/requests', ['spotify_track_id' => 'x'])
        ->assertSessionHasErrors(['request' => 'Requests are paused by the bar.']);
});

it('rejects requests from someone who has not joined', function () {
    hostSession();

    $this->post('/j/tbar01/requests', ['spotify_track_id' => 'x'])->assertForbidden();
});

it('orders the queue by votes and removes a song voted off', function () {
    $session = hostSession(['downvote_threshold' => 2]);
    $first = $session->queueItems()->create(['track_id' => Track::fromSpotify(spotifyTrack('first'))->id, 'source' => QueueSource::Request, 'status' => QueueStatus::Queued]);
    $second = $session->queueItems()->create(['track_id' => Track::fromSpotify(spotifyTrack('second'))->id, 'source' => QueueSource::Request, 'status' => QueueStatus::Queued]);

    $voter = patronIn($session, 'Voter');
    $this->withCookies(asPatron($voter))->post("/j/tbar01/queue/{$second->id}/vote", ['value' => 1])->assertSessionHasNoErrors();
    expect($session->upNext()->first()->id)->toBe($second->id);

    $this->withCookies(asPatron($voter))->post("/j/tbar01/queue/{$first->id}/vote", ['value' => -1]);
    $this->withCookies(asPatron(patronIn($session, 'Other')))->post("/j/tbar01/queue/{$first->id}/vote", ['value' => -1]);

    expect($first->fresh()->status)->toBe(QueueStatus::Removed)
        ->and($first->fresh()->removed_reason)->toBe('voted_off');
});

it('does not let a patron vote on their own request', function () {
    $session = hostSession();
    $patron = patronIn($session);
    $item = $session->queueItems()->create(['track_id' => Track::fromSpotify(spotifyTrack('mine'))->id, 'patron_id' => $patron->id, 'source' => QueueSource::Request, 'status' => QueueStatus::Queued]);

    $this->withCookies(asPatron($patron))->post("/j/tbar01/queue/{$item->id}/vote", ['value' => 1])
        ->assertSessionHasErrors('vote');
});

it('lets the host veto a queued song', function () {
    $session = hostSession();
    $item = $session->queueItems()->create(['track_id' => Track::fromSpotify(spotifyTrack('meh'))->id, 'source' => QueueSource::Request, 'status' => QueueStatus::Queued]);

    $this->actingAs($session->venue->user)->delete("/host/queue/{$item->id}")->assertRedirect();

    expect($item->fresh()->status)->toBe(QueueStatus::Removed)
        ->and($item->fresh()->removed_reason)->toBe('vetoed');
});

it('does not let another host veto', function () {
    $session = hostSession();
    $item = $session->queueItems()->create(['track_id' => Track::fromSpotify(spotifyTrack('meh'))->id, 'source' => QueueSource::Request, 'status' => QueueStatus::Queued]);

    $this->actingAs(User::factory()->create())->delete("/host/queue/{$item->id}")->assertNotFound();
});
