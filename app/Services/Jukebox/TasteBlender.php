<?php

namespace App\Services\Jukebox;

use App\Enums\QueueStatus;
use App\Models\JukeboxSession;
use App\Models\TasteProfile;
use App\Models\Track;
use Illuminate\Support\Arr;

/**
 * Picks a track that fits the people in the room when nobody has requested one.
 *
 * Candidates are the top tracks of everyone present. Each candidate scores
 * 3 points for every present patron who has it as a top track, plus 1 point
 * for every present patron who has one of its artists as a top artist.
 */
class TasteBlender
{
    /**
     * @return list<array{track: array<string, mixed>, score: int}>
     */
    public function rank(JukeboxSession $session): array
    {
        $profiles = TasteProfile::query()
            ->whereIn('patron_id', $session->presentPatrons()->select('id'))
            ->get();

        if ($profiles->isEmpty()) {
            return [];
        }

        $venue = $session->venue;
        $recent = $this->recentlyHeard($session);

        $candidates = [];
        foreach ($profiles as $profile) {
            foreach ($profile->top_tracks as $track) {
                $candidates[$track['id']] ??= $track;
            }
        }

        $ranked = [];
        foreach ($candidates as $id => $track) {
            if (in_array($id, $recent, true) || (! $venue->allow_explicit && ($track['explicit'] ?? false))) {
                continue;
            }

            $artistIds = array_column($track['artists'] ?? [], 'id');
            $score = 0;
            foreach ($profiles as $profile) {
                if (in_array($id, array_column($profile->top_tracks, 'id'), true)) {
                    $score += 3;
                }
                if (array_intersect($artistIds, $profile->artistIds()) !== []) {
                    $score += 1;
                }
            }

            $ranked[] = ['track' => $track, 'score' => $score];
        }

        usort($ranked, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $ranked;
    }

    /** Pick one of the best few, so the room does not hear the same order every night. */
    public function pick(JukeboxSession $session): ?Track
    {
        $ranked = $this->rank($session);

        if ($ranked === []) {
            return null;
        }

        $best = $ranked[0]['score'];
        $pool = array_slice(array_filter($ranked, fn ($r) => $r['score'] >= $best - 2), 0, (int) config('jukebox.engine_pool', 3));

        return Track::fromSpotify(Arr::random($pool)['track']);
    }

    /** @return array<int, string> Spotify ids heard or queued within the venue's repeat window. */
    private function recentlyHeard(JukeboxSession $session): array
    {
        $since = now()->subMinutes($session->venue->repeat_window_minutes);

        return $session->queueItems()
            ->join('tracks', 'tracks.id', '=', 'queue_items.track_id')
            ->where(fn ($q) => $q
                ->whereIn('queue_items.status', QueueStatus::live())
                ->orWhere('queue_items.started_at', '>=', $since))
            ->pluck('tracks.spotify_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();
    }
}
