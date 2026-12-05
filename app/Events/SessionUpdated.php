<?php

namespace App\Events;

use App\Models\JukeboxSession;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Throwable;

/**
 * Tells every phone and screen in the venue to reload the queue.
 * Carries no data: clients fetch fresh state, so nothing private leaks.
 */
class SessionUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public string $venueSlug) {}

    public static function notify(JukeboxSession $session): void
    {
        try {
            event(new self($session->venue->slug));
        } catch (Throwable $e) {
            // Reverb not running should never break a request; clients also poll.
            report($e);
        }
    }

    public function broadcastOn(): Channel
    {
        return new Channel('venue.'.$this->venueSlug);
    }

    public function broadcastAs(): string
    {
        return 'session.updated';
    }
}
