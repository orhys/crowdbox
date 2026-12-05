<?php

namespace App\Console\Commands;

use App\Models\JukeboxSession;
use App\Services\Jukebox\Conductor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('jukebox:tick')]
#[Description('Sync every open jukebox session with its host\'s Spotify player')]
class JukeboxTick extends Command
{
    public function handle(Conductor $conductor): int
    {
        JukeboxSession::query()
            ->whereNull('ended_at')
            ->whereHas('venue.user', fn ($q) => $q->whereNotNull('spotify_refresh_token'))
            ->with('venue.user')
            ->each(fn (JukeboxSession $session) => $conductor->tick($session));

        return self::SUCCESS;
    }
}
