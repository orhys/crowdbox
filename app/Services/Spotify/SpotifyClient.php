<?php

namespace App\Services\Spotify;

use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SpotifyClient
{
    private const API = 'https://api.spotify.com/v1';

    private function __construct(private string $token) {}

    /** A client acting as the host, refreshing their token when it is near expiry. */
    public static function forUser(User $user): self
    {
        if (! $user->hasSpotify()) {
            throw new SpotifyException('Spotify is not connected', 401);
        }

        if ($user->spotify_access_token === null || $user->spotify_token_expires_at === null || $user->spotify_token_expires_at->subSeconds(60)->isPast()) {
            $tokens = app(SpotifyOAuth::class)->refresh((string) $user->spotify_refresh_token);
            $user->forceFill([
                'spotify_access_token' => $tokens['access_token'],
                'spotify_refresh_token' => $tokens['refresh_token'] ?? $user->spotify_refresh_token,
                'spotify_token_expires_at' => now()->addSeconds($tokens['expires_in']),
            ])->save();
        }

        return new self((string) $user->spotify_access_token);
    }

    public static function withToken(string $token): self
    {
        return new self($token);
    }

    /** @return array<string, mixed> */
    public function me(): array
    {
        return $this->send('get', '/me')->json();
    }

    /** @return list<array<string, mixed>> */
    public function searchTracks(string $query, int $limit = 10): array
    {
        $json = $this->send('get', '/search', ['q' => $query, 'type' => 'track', 'limit' => $limit])->json();

        return array_values(array_filter($json['tracks']['items'] ?? []));
    }

    /** @return array<string, mixed> */
    public function track(string $id): array
    {
        return $this->send('get', '/tracks/'.rawurlencode($id))->json();
    }

    /**
     * The player's state, or null when the account has no active device.
     *
     * @return array<string, mixed>|null
     */
    public function playerState(): ?array
    {
        $response = $this->send('get', '/me/player');

        return $response->status() === 204 ? null : $response->json();
    }

    public function addToQueue(string $uri): void
    {
        $this->send('post', '/me/player/queue?'.http_build_query(['uri' => $uri]));
    }

    public function play(string $uri): void
    {
        $this->send('put', '/me/player/play', ['uris' => [$uri]]);
    }

    /** @return list<array<string, mixed>> */
    public function topArtists(int $limit = 30): array
    {
        return $this->send('get', '/me/top/artists', ['limit' => $limit, 'time_range' => 'medium_term'])->json('items') ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function topTracks(int $limit = 50): array
    {
        return $this->send('get', '/me/top/tracks', ['limit' => $limit, 'time_range' => 'medium_term'])->json('items') ?? [];
    }

    /** @param  array<string, mixed>  $data */
    private function send(string $method, string $path, array $data = []): Response
    {
        $response = Http::withToken($this->token)
            ->acceptJson()
            ->timeout(10)
            ->{$method}(self::API.$path, $data);

        if ($response->failed()) {
            throw new SpotifyException(
                (string) ($response->json('error.message') ?? $response->reason()),
                $response->status(),
                $response->json('error.reason'),
            );
        }

        return $response;
    }
}
