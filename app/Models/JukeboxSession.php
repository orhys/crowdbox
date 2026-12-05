<?php

namespace App\Models;

use App\Enums\QueueStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One night of music at a venue.
 *
 * @property int $id
 * @property int $venue_id
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $ended_at
 * @property bool $requests_paused
 * @property array<string, mixed>|null $player
 * @property string|null $player_error
 * @property-read Venue $venue
 */
#[Fillable(['started_at', 'ended_at', 'requests_paused', 'player', 'player_error'])]
class JukeboxSession extends Model
{
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'requests_paused' => 'boolean',
            'player' => 'array',
        ];
    }

    /** @return BelongsTo<Venue, $this> */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /** @return HasMany<CheckIn, $this> */
    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    /** @return HasMany<QueueItem, $this> */
    public function queueItems(): HasMany
    {
        return $this->hasMany(QueueItem::class);
    }

    /**
     * Patrons who are in the room right now.
     *
     * @return Builder<Patron>
     */
    public function presentPatrons(): Builder
    {
        return Patron::query()->whereHas('checkIns', fn (Builder $q) => $q
            ->where('jukebox_session_id', $this->id)
            ->whereNull('left_at')
            ->where('last_seen_at', '>=', now()->subMinutes((int) config('jukebox.presence_minutes'))));
    }

    /**
     * Requests waiting to be sent, best first.
     *
     * @return HasMany<QueueItem, $this>
     */
    public function upNext(): HasMany
    {
        return $this->queueItems()
            ->where('status', QueueStatus::Queued)
            ->orderByDesc('score')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function isActive(): bool
    {
        return $this->ended_at === null;
    }
}
