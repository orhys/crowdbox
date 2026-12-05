<?php

use App\Models\Patron;
use App\Models\User;
use App\Services\Jukebox\PatronResolver;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

it('asks a new guest for a name, then lets them in', function () {
    $session = hostSession();

    $this->get('/j/tbar01')->assertInertia(fn (Assert $page) => $page->component('room/join')->where('venue.name', 'Test Bar'));

    $response = $this->post('/j/tbar01/join', ['display_name' => '  Jo  ']);
    $response->assertRedirect('/j/tbar01')->assertCookie(PatronResolver::COOKIE);

    $patron = Patron::sole();
    expect($patron->display_name)->toBe('Jo');

    $this->withCookies(asPatron($patron))->get('/j/tbar01')
        ->assertInertia(fn (Assert $page) => $page->component('room/show')
            ->where('me.name', 'Jo')
            ->where('state.present_count', 1));

    expect($session->checkIns()->where('patron_id', $patron->id)->exists())->toBeTrue();
});

it('shows the room as closed when no night is running', function () {
    hostSession()->update(['ended_at' => now()]);
    $patron = Patron::create(['token' => 'tok', 'display_name' => 'Jo']);

    $this->withCookies(asPatron($patron))->get('/j/tbar01')
        ->assertInertia(fn (Assert $page) => $page->component('room/show')->where('state', null));
});

it('creates a venue for a new host', function () {
    $user = User::factory()->create(['name' => 'Orla Smith']);

    $this->actingAs($user)->get('/host')->assertInertia(fn (Assert $page) => $page
        ->component('host/index')
        ->where('venue.name', "Orla's place")
        ->where('spotify.connected', false)
        ->has('qrSvg'));
});

it('starts and ends a night', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/host');

    $this->post('/host/session')->assertRedirect();
    expect($user->fresh()->venue->activeSession)->not->toBeNull();

    $this->delete('/host/session')->assertRedirect();
    expect($user->fresh()->venue->activeSession)->toBeNull();
});

it('renders the TV screen without signing in', function () {
    hostSession();

    $this->get('/tv/tbar01')->assertInertia(fn (Assert $page) => $page->component('tv')->has('qrSvg')->has('state'));
});

it('saves a patron\'s taste from Spotify without keeping their tokens', function () {
    $session = hostSession();
    $patron = patronIn($session);

    Http::fake([
        'accounts.spotify.com/api/token' => Http::response(['access_token' => 'patron-token', 'refresh_token' => 'patron-refresh', 'expires_in' => 3600]),
        'api.spotify.com/v1/me/top/artists*' => Http::response(['items' => [['id' => 'artX', 'name' => 'X', 'genres' => []]]]),
        'api.spotify.com/v1/me/top/tracks*' => Http::response(['items' => [spotifyTrack('fav', ['artX'])]]),
        'api.spotify.com/v1/me' => Http::response(['id' => 'sam123', 'display_name' => 'Sam']),
    ]);

    $this->withCookies(asPatron($patron))
        ->withSession(['spotify_oauth' => ['state' => 'abc', 'role' => 'patron', 'venue' => 'tbar01', 'patron' => $patron->id]])
        ->get('/auth/callback?code=xyz&state=abc')
        ->assertRedirect('/j/tbar01');

    $profile = $patron->fresh()->tasteProfile;
    expect($profile->top_artists)->toBe([['id' => 'artX', 'name' => 'X']])
        ->and($profile->top_tracks[0]['id'])->toBe('fav')
        ->and(json_encode($patron->fresh()->toArray()))->not->toContain('patron-token');
});

it('connects the host\'s Spotify account', function () {
    $user = User::factory()->create();

    Http::fake([
        'accounts.spotify.com/api/token' => Http::response(['access_token' => 'h-token', 'refresh_token' => 'h-refresh', 'expires_in' => 3600]),
        'api.spotify.com/v1/me' => Http::response(['id' => 'host1', 'display_name' => 'DJ Host']),
    ]);

    $this->actingAs($user)
        ->withSession(['spotify_oauth' => ['state' => 'st', 'role' => 'host']])
        ->get('/auth/callback?code=c&state=st')
        ->assertRedirect('/host');

    $user->refresh();
    expect($user->spotify_name)->toBe('DJ Host')
        ->and($user->spotify_refresh_token)->toBe('h-refresh')
        ->and($user->getRawOriginal('spotify_refresh_token'))->not->toBe('h-refresh');
});

it('rejects a callback with the wrong state', function () {
    $this->withSession(['spotify_oauth' => ['state' => 'right', 'role' => 'host']])
        ->get('/auth/callback?code=c&state=wrong')
        ->assertStatus(419);
});
