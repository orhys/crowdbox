<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $jukebox_session_id
 * @property int $patron_id
 * @property CarbonImmutable $joined_at
 * @property CarbonImmutable $last_seen_at
 * @property CarbonImmutable|null $left_at
 */
#[Fillable(['jukebox_session_id', 'patron_id', 'joined_at', 'last_seen_at', 'left_at'])]
class CheckIn extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'left_at' => 'datetime',
        ];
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
}
