<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A cached Spotify track.
 *
 * @property int $id
 * @property string $spotify_id
 * @property string $uri
 * @property string $name
 * @property string $artist_names
 * @property list<string> $artist_ids
 * @property string|null $album
 * @property string|null $image_url
 * @property int $duration_ms
 * @property bool $explicit
 */
#[Fillable(['spotify_id', 'uri', 'name', 'artist_names', 'artist_ids', 'album', 'image_url', 'duration_ms', 'explicit'])]
class Track extends Model
{
    protected function casts(): array
    {
        return [
            'artist_ids' => 'array',
            'explicit' => 'boolean',
        ];
    }

    /**
     * Trim a Spotify track object down to what Crowdbox keeps.
     *
     * @param  array<string, mixed>  $track
     * @return array<string, mixed>
     */
    public static function attributesFromSpotify(array $track): array
    {
        $artists = $track['artists'] ?? [];
        $images = $track['album']['images'] ?? [];

        return [
            'spotify_id' => $track['id'],
            'uri' => $track['uri'] ?? 'spotify:track:'.$track['id'],
            'name' => $track['name'],
            'artist_names' => implode(', ', array_column($artists, 'name')),
            'artist_ids' => array_column($artists, 'id'),
            'album' => $track['album']['name'] ?? null,
            // Spotify lists images largest first; take a mid-size one when there is one.
            'image_url' => ($images[1] ?? $images[0] ?? [])['url'] ?? null,
            'duration_ms' => (int) ($track['duration_ms'] ?? 0),
            'explicit' => (bool) ($track['explicit'] ?? false),
        ];
    }

    /** @param  array<string, mixed>  $track */
    public static function fromSpotify(array $track): self
    {
        $attributes = self::attributesFromSpotify($track);

        return self::updateOrCreate(['spotify_id' => $attributes['spotify_id']], $attributes);
    }

    /** @return array<string, mixed> */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'spotify_id' => $this->spotify_id,
            'name' => $this->name,
            'artists' => $this->artist_names,
            'album' => $this->album,
            'image_url' => $this->image_url,
            'duration_ms' => $this->duration_ms,
            'explicit' => $this->explicit,
        ];
    }
}
