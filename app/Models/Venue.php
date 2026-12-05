<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $slug
 * @property int $max_active_requests
 * @property int $cooldown_minutes
 * @property int $repeat_window_minutes
 * @property int $downvote_threshold
 * @property bool $allow_explicit
 * @property-read User $user
 * @property-read JukeboxSession|null $activeSession
 */
#[Fillable(['name', 'slug', 'max_active_requests', 'cooldown_minutes', 'repeat_window_minutes', 'downvote_threshold', 'allow_explicit'])]
class Venue extends Model
{
    protected function casts(): array
    {
        return [
            'allow_explicit' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<JukeboxSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(JukeboxSession::class);
    }

    /** @return HasOne<JukeboxSession, $this> */
    public function activeSession(): HasOne
    {
        return $this->hasOne(JukeboxSession::class)->whereNull('ended_at')->latestOfMany('started_at');
    }

    public function joinUrl(): string
    {
        return rtrim((string) config('jukebox.public_url'), '/').'/j/'.$this->slug;
    }
}
