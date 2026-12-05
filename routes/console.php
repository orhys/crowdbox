<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Keep each open jukebox in step with its host's Spotify player.
// Run locally by the "scheduler" process in `composer dev` (schedule:work).
Schedule::command('jukebox:tick')->everyFiveSeconds()->withoutOverlapping();
