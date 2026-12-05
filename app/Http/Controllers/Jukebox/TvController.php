<?php

namespace App\Http\Controllers\Jukebox;

use App\Http\Controllers\Controller;
use App\Models\Venue;
use App\Services\Jukebox\SessionState;
use App\Support\QrCode;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Now Playing screen for the bar's TVs.
 */
class TvController extends Controller
{
    public function show(Venue $venue, SessionState $state): Response
    {
        return Inertia::render('tv', [
            'venue' => $venue->only(['name', 'slug']),
            'joinUrl' => $venue->joinUrl(),
            'qrSvg' => QrCode::svg($venue->joinUrl(), 320),
            'state' => $state->for($venue->activeSession),
        ]);
    }
}
