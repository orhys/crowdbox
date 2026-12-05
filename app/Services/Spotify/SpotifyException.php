<?php

namespace App\Services\Spotify;

use RuntimeException;

class SpotifyException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 0, public readonly ?string $reason = null)
    {
        parent::__construct($message, $status);
    }

    /** A message that makes sense to the host or a patron. */
    public function friendly(): string
    {
        return match (true) {
            $this->reason === 'NO_ACTIVE_DEVICE' || $this->status === 404 => 'Spotify has no active device. Open Spotify on the speaker, phone or computer you want to use and play something.',
            $this->reason === 'PREMIUM_REQUIRED' => 'Controlling playback needs a Spotify Premium account.',
            $this->status === 403 => 'Spotify refused the request. If the app is in development mode, add this Spotify account under User Management in the Spotify developer dashboard.',
            $this->status === 401 => 'The Spotify connection expired. Connect Spotify again.',
            $this->status === 429 => 'Spotify is rate limiting requests. Try again in a minute.',
            default => 'Spotify error: '.$this->getMessage(),
        };
    }
}
