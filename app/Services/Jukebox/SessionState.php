<?php

namespace App\Services\Jukebox;

use App\Enums\QueueStatus;
use App\Models\JukeboxSession;
use App\Models\Patron;
use App\Models\QueueItem;
use App\Models\Vote;

/**
 * The shape of a live session as phones, the bartender view and the TV see it.
 */
class SessionState
{
    /** @return array<string, mixed>|null */
    public function for(?JukeboxSession $session, ?Patron $viewer = null): ?array
    {
        if ($session === null || ! $session->isActive()) {
            return null;
        }

        $items = $session->queueItems()
            ->whereIn('status', QueueStatus::live())
            ->with(['track', 'patron'])
            ->get();

        $myVotes = $viewer === null ? [] : Vote::where('patron_id', $viewer->id)
            ->whereIn('queue_item_id', $items->pluck('id'))
            ->pluck('value', 'queue_item_id')
            ->all();

        $card = fn (QueueItem $item) => [
            'id' => $item->id,
            'track' => $item->track->toCard(),
            'source' => $item->source->value,
            'status' => $item->status->value,
            'score' => $item->score,
            'requested_by' => $item->patron?->display_name,
            'mine' => $viewer !== null && $item->patron_id === $viewer->id,
            'my_vote' => $myVotes[$item->id] ?? 0,
        ];

        $queued = $items->where('status', QueueStatus::Queued)
            ->sortBy([['score', 'desc'], ['created_at', 'asc'], ['id', 'asc']]);

        $present = $session->presentPatrons();

        return [
            'id' => $session->id,
            'started_at' => $session->started_at->toIso8601String(),
            'requests_paused' => $session->requests_paused,
            'player' => $session->player,
            'player_error' => $session->player_error,
            'now_playing' => ($playing = $items->firstWhere('status', QueueStatus::Playing)) ? $card($playing) : null,
            'up_next' => $items->where('status', QueueStatus::Sent)->map($card)->values()->all(),
            'queue' => $queued->map($card)->values()->all(),
            'present_count' => (clone $present)->count(),
            'taste_count' => (clone $present)->has('tasteProfile')->count(),
        ];
    }
}
