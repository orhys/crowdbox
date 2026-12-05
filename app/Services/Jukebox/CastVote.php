<?php

namespace App\Services\Jukebox;

use App\Enums\QueueStatus;
use App\Events\SessionUpdated;
use App\Models\Patron;
use App\Models\QueueItem;
use App\Models\Vote;
use Illuminate\Validation\ValidationException;

class CastVote
{
    /** @param  int  $value  1 = up, -1 = down, 0 = take the vote back */
    public function handle(QueueItem $item, Patron $patron, int $value): void
    {
        if ($item->status !== QueueStatus::Queued || ! $item->session->isActive()) {
            throw ValidationException::withMessages(['vote' => 'Voting has closed for that song.']);
        }

        if ($item->patron_id === $patron->id) {
            throw ValidationException::withMessages(['vote' => 'You cannot vote on your own request.']);
        }

        if ($value === 0) {
            Vote::where('queue_item_id', $item->id)->where('patron_id', $patron->id)->delete();
        } else {
            Vote::updateOrCreate(['queue_item_id' => $item->id, 'patron_id' => $patron->id], ['value' => $value > 0 ? 1 : -1]);
        }

        $item->recountScore();

        if ($item->score <= -$item->session->venue->downvote_threshold) {
            $item->update(['status' => QueueStatus::Removed, 'removed_reason' => 'voted_off', 'ended_at' => now()]);
        }

        SessionUpdated::notify($item->session);
    }
}
