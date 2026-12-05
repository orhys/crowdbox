<?php

namespace App\Models;

use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $jukebox_session_id
 * @property int $track_id
 * @property int|null $patron_id
 * @property QueueSource $source
 * @property QueueStatus $status
 * @property int $score
 * @property string|null $removed_reason
 * @property CarbonImmutable|null $sent_at
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $ended_at
 * @property CarbonImmutable $created_at
 * @property-read Track $track
 * @property-read Patron|null $patron
 * @property-read JukeboxSession $session
 */
#[Fillable(['track_id', 'patron_id', 'source', 'status', 'score', 'removed_reason', 'sent_at', 'started_at', 'ended_at'])]
class QueueItem extends Model
{
    protected function casts(): array
    {
        return [
            'source' => QueueSource::class,
            'status' => QueueStatus::class,
            'sent_at' => 'datetime',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Track, $this> */
    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    /** @return BelongsTo<Patron, $this> */
    public function patron(): BelongsTo
    {
        return $this->belongsTo(Patron::class);
    }

    /** @return BelongsTo<JukeboxSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(JukeboxSession::class, 'jukebox_session_id');
    }

    /** @return HasMany<Vote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function recountScore(): void
    {
        $this->score = (int) $this->votes()->sum('value');
        $this->save();
    }
}
