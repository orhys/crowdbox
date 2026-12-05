<?php

namespace App\Services\Spotify;

use Illuminate\Support\Facades\Http;

class SpotifyOAuth
{
    public const HOST_SCOPES = [
        'user-read-playback-state',
        'user-modify-playback-state',
        'user-read-currently-playing',
    ];

    /** Patrons only share taste; Crowdbox never plays from their account. */
    public const PATRON_SCOPES = ['user-top-read'];

    /** @param  list<string>  $scopes */
    public function authorizeUrl(array $scopes, string $state): string
    {
        return 'https://accounts.spotify.com/authorize?'.http_build_query([
            'client_id' => config('services.spotify.client_id'),
            'response_type' => 'code',
            'redirect_uri' => config('services.spotify.redirect'),
            'scope' => implode(' ', $scopes),
            'state' => $state,
            'show_dialog' => 'true',
        ]);
    }

    /**
     * @return array{access_token: string, refresh_token?: string, expires_in: int}
     */
    public function exchangeCode(string $code): array
    {
        return $this->token([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('services.spotify.redirect'),
        ]);
    }

    /**
     * @return array{access_token: string, refresh_token?: string, expires_in: int}
     */
    public function refresh(string $refreshToken): array
    {
        return $this->token([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);
    }

    /**
     * @param  array<string, string>  $form
     * @return array{access_token: string, refresh_token?: string, expires_in: int}
     */
    private function token(array $form): array
    {
        $response = Http::asForm()
            ->withBasicAuth((string) config('services.spotify.client_id'), (string) config('services.spotify.client_secret'))
            ->post('https://accounts.spotify.com/api/token', $form);

        $json = $response->json() ?? [];

        if ($response->failed() || ! isset($json['access_token'])) {
            throw new SpotifyException($json['error_description'] ?? $json['error'] ?? 'Token request failed', $response->status());
        }

        return $json;
    }
}
