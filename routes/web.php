<?php

use App\Http\Controllers\Jukebox\HostController;
use App\Http\Controllers\Jukebox\RoomController;
use App\Http\Controllers\Jukebox\SpotifyAuthController;
use App\Http\Controllers\Jukebox\TvController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', '/host')->name('dashboard');
});

// Host (bar owner / bartender)
Route::middleware('auth')->prefix('host')->name('host.')->controller(HostController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::put('venue', 'updateVenue')->name('venue.update');
    Route::post('session', 'start')->name('session.start');
    Route::delete('session', 'end')->name('session.end');
    Route::post('session/pause', 'togglePause')->name('session.pause');
    Route::post('session/sync', 'sync')->name('session.sync');
    Route::delete('queue/{item}', 'veto')->name('queue.veto');
});

// Spotify sign-in (host plays music, patrons share taste). The callback
// path matches the redirect URI registered in the Spotify developer app.
Route::get('host/spotify/connect', [SpotifyAuthController::class, 'connectHost'])->middleware('auth')->name('host.spotify.connect');
Route::get('j/{venue}/spotify/connect', [SpotifyAuthController::class, 'connectPatron'])->name('room.spotify.connect');
Route::get('auth/callback', [SpotifyAuthController::class, 'callback'])->name('spotify.callback');

// Patrons (no account; recognised by cookie)
Route::prefix('j/{venue}')->name('room.')->controller(RoomController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('join', 'join')->name('join')->middleware('throttle:10,1');
    Route::get('search', 'search')->name('search')->middleware('throttle:60,1');
    Route::post('requests', 'request')->name('request')->middleware('throttle:20,1');
    Route::post('queue/{item}/vote', 'vote')->name('vote')->middleware('throttle:60,1');
    Route::post('leave', 'leave')->name('leave');
});

// Now Playing screen for TVs
Route::get('tv/{venue}', [TvController::class, 'show'])->name('tv.show');

require __DIR__.'/settings.php';
