<?php

namespace App\Services\Jukebox;

use App\Models\CheckIn;
use App\Models\JukeboxSession;
use App\Models\Patron;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Guests are recognised by a long-lived cookie, so no account is needed.
 */
class PatronResolver
{
    public const COOKIE = 'crowdbox_patron';

    public function current(Request $request): ?Patron
    {
        $token = $request->cookie(self::COOKIE);

        return is_string($token) ? Patron::where('token', $token)->first() : null;
    }

    public function create(string $displayName): Patron
    {
        $patron = Patron::create(['token' => (string) Str::uuid(), 'display_name' => $displayName]);

        Cookie::queue(Cookie::forever(self::COOKIE, $patron->token));

        return $patron;
    }

    /** Record that the patron is in the room (joins the session on first visit). */
    public function checkIn(JukeboxSession $session, Patron $patron): CheckIn
    {
        $checkIn = CheckIn::firstOrNew(['jukebox_session_id' => $session->id, 'patron_id' => $patron->id]);
        $checkIn->joined_at ??= now();
        $checkIn->last_seen_at = now();
        $checkIn->left_at = null;
        $checkIn->save();

        return $checkIn;
    }
}
