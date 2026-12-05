<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A guest, identified by a cookie. No account needed.
 *
 * @property int $id
 * @property string $token
 * @property string $display_name
 * @property string|null $spotify_id
 * @property-read TasteProfile|null $tasteProfile
 */
#[Fillable(['token', 'display_name', 'spotify_id'])]
class Patron extends Model
{
    /** @return HasOne<TasteProfile, $this> */
    public function tasteProfile(): HasOne
    {
        return $this->hasOne(TasteProfile::class);
    }

    /** @return HasMany<CheckIn, $this> */
    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }
}
