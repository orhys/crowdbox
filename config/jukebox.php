<?php

return [

    /*
     * Base URL phones use to reach the app (QR codes and join links).
     * At home, set this to your Mac's LAN address, e.g. http://192.168.1.20:8000.
     */
    'public_url' => env('JUKEBOX_PUBLIC_URL') ?: env('APP_URL'),

    /*
     * Set to 0.0.0.0 to let `composer dev` serve on your LAN so phones can join.
     */
    'serve_host' => env('JUKEBOX_SERVE_HOST'),

    /*
     * Queue the next song in Spotify when the current one has this many
     * seconds left (or immediately when nothing is playing).
     */
    'queue_ahead_seconds' => 20,

    /*
     * A checked-in patron counts toward the room's taste while they have
     * been seen within this many minutes.
     */
    'presence_minutes' => 60,

    /*
     * When the queue is empty, the taste blender picks at random among
     * this many of its best-scoring tracks.
     */
    'engine_pool' => 3,

    /*
     * Default house rules for new venues.
     */
    'defaults' => [
        'max_active_requests' => 1,
        'cooldown_minutes' => 10,
        'repeat_window_minutes' => 90,
        'downvote_threshold' => 3,
        'allow_explicit' => true,
    ],

];
