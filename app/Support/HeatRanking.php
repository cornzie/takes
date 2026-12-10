<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Ranks takes by "heat": how divisive a take is right now, in a way one person
 * can't easily game.
 *
 *   heat = split × volume × freshness   (0–100)
 *
 * - split:     1 at a perfect 50/50, 0 when everyone agrees (or disagrees)
 * - volume:    log-scaled counted votes, full at VOLUME_FULL votes, so 1,000
 *              votes beats 100 but doesn't drown out everything else
 * - freshness: halves every HALF_LIFE_HOURS, so old takes cool down
 *
 * A vote only counts if the voter has also voted on at least MIN_VOTER_VOTES
 * *other* takes, so a fresh account that just votes for one take doesn't move
 * it. (A patient sock puppet can still qualify; this raises the cost, it
 * doesn't make spam impossible.) A take needs MIN_TAKE_VOTES counted votes
 * to be ranked at all, so a 1–1 split isn't "hot".
 *
 * @phpstan-type RankedTake array{id: int, body: string, spice: int|null, agree: int, disagree: int, total: int, agree_pct: int, heat: int}
 */
class HeatRanking
{
    public const MIN_VOTER_VOTES = 5;

    public const MIN_TAKE_VOTES = 5;

    public const VOLUME_FULL = 50;

    public const HALF_LIFE_HOURS = 24;

    /** Takes older than this can't rank: by then heat would round to 0. */
    public const WINDOW_DAYS = 7;

    /** Every open Battleground polls; share one computation between them. */
    public const CACHE_SECONDS = 5;

    /**
     * @return Collection<int, RankedTake>
     */
    public static function ranked(): Collection
    {
        return Cache::remember('heat-ranking', self::CACHE_SECONDS, fn () => self::compute());
    }

    /**
     * @return Collection<int, RankedTake>
     */
    public static function compute(): Collection
    {
        $countedVoters = DB::table('votes')
            ->select('voter_id')
            ->groupBy('voter_id')
            // +1: the vote on the take being ranked doesn't count towards the bar.
            ->havingRaw('count(*) >= ?', [self::MIN_VOTER_VOTES + 1]);

        $rows = DB::table('votes')
            ->join('takes', 'takes.id', '=', 'votes.take_id')
            ->whereIn('votes.voter_id', $countedVoters)
            ->where('takes.created_at', '>=', now()->subDays(self::WINDOW_DAYS))
            ->groupBy('takes.id', 'takes.body', 'takes.spice', 'takes.created_at')
            ->havingRaw('count(*) >= ?', [self::MIN_TAKE_VOTES])
            ->select([
                'takes.id', 'takes.body', 'takes.spice', 'takes.created_at',
                DB::raw('sum(case when votes.agree then 1 else 0 end) as agree'),
                DB::raw('count(*) as total'),
            ])
            ->get();

        $now = now();

        /** @var Collection<int, RankedTake> $ranked */
        $ranked = $rows
            ->map(function (\stdClass $row) use ($now): array {
                $total = (int) $row->total;
                $agree = (int) $row->agree;
                $ageHours = max(0, $now->diffInMinutes($row->created_at, true) / 60);

                $split = 1 - abs($agree - ($total - $agree)) / $total;
                $volume = min(1, log10(1 + $total) / log10(1 + self::VOLUME_FULL));
                $freshness = 0.5 ** ($ageHours / self::HALF_LIFE_HOURS);

                return [
                    'id' => (int) $row->id,
                    'body' => (string) $row->body,
                    'spice' => $row->spice === null ? null : (int) $row->spice,
                    'agree' => $agree,
                    'disagree' => $total - $agree,
                    'total' => $total,
                    'agree_pct' => (int) round(100 * $agree / $total),
                    'heat' => (int) round(100 * $split * $volume * $freshness),
                ];
            })
            // A take that has cooled to 0° isn't hot, whatever its spice.
            ->filter(fn (array $take): bool => $take['heat'] > 0)
            // Spice only breaks ties: the AI never decides the ranking.
            ->sortBy([['heat', 'desc'], ['spice', 'desc'], ['total', 'desc'], ['id', 'desc']])
            ->values();

        return $ranked;
    }
}
