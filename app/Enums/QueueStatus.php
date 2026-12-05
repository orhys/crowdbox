<?php

namespace App\Enums;

enum QueueStatus: string
{
    /** Waiting in Crowdbox's queue; can still be voted off. */
    case Queued = 'queued';

    /** Handed to Spotify's queue; plays after the current track. */
    case Sent = 'sent';

    case Playing = 'playing';

    case Played = 'played';

    case Removed = 'removed';

    /**
     * Statuses that count as "still to come or on now".
     *
     * @return list<self>
     */
    public static function live(): array
    {
        return [self::Queued, self::Sent, self::Playing];
    }
}
