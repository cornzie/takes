<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Thin wrapper over the Postgres functions in Supabase (`my_matches`,
 * `revealed_name`). SQLite (tests) gets the same logic in portable SQL.
 */
class Matches
{
    /** Must match `having count(*) >= 5` in the my_matches() migration. */
    public const MIN_SHARED = 5;

    /**
     * Rows normalised to ints, since drivers differ in what they return.
     *
     * @return Collection<int, array{other_id: int, shared: int, match_pct: int}>
     */
    public static function for(int $userId): Collection
    {
        return collect(self::rows($userId))->map(fn (\stdClass $row): array => [
            'other_id' => (int) $row->other_id,
            'shared' => (int) $row->shared,
            'match_pct' => (int) $row->match_pct,
        ])->values();
    }

    /** @return array<int, \stdClass> */
    private static function rows(int $userId): array
    {
        if (DB::getDriverName() === 'pgsql') {
            return DB::select('select * from my_matches(?)', [$userId]);
        }

        return DB::select(<<<'SQL'
            select o.voter_id as other_id,
                   count(*) as shared,
                   cast(round(100.0 * sum(case when o.agree = m.agree then 1 else 0 end) / count(*)) as integer) as match_pct
            from votes m
            join votes o on o.take_id = m.take_id and o.voter_id <> m.voter_id
            where m.voter_id = ?
            group by o.voter_id
            having count(*) >= ?
            order by 3 desc, 2 desc, 1
        SQL, [$userId, self::MIN_SHARED]);
    }

    /** The other person's name, only if both of you asked to reveal. */
    public static function revealedName(int $userId, int $otherId): ?string
    {
        if (DB::getDriverName() === 'pgsql') {
            return DB::selectOne('select revealed_name(?, ?) as name', [$userId, $otherId])?->name;
        }

        $mutual = DB::table('reveals')->where(['requester_id' => $userId, 'target_id' => $otherId])->exists()
            && DB::table('reveals')->where(['requester_id' => $otherId, 'target_id' => $userId])->exists();

        return $mutual ? DB::table('users')->where('id', $otherId)->value('name') : null;
    }
}
