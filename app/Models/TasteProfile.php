<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $patron_id
 * @property list<array{id: string, name: string}> $top_artists
 * @property list<array<string, mixed>> $top_tracks
 * @property CarbonImmutable $refreshed_at
 */
#[Fillable(['top_artists', 'top_tracks', 'refreshed_at'])]
class TasteProfile extends Model
{
    protected function casts(): array
    {
        return [
            'top_artists' => 'array',
            'top_tracks' => 'array',
            'refreshed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Patron, $this> */
    public function patron(): BelongsTo
    {
        return $this->belongsTo(Patron::class);
    }

    /** @return list<string> */
    public function artistIds(): array
    {
        return array_column($this->top_artists, 'id');
    }
}
