<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * An anonymous hot take. The author lives in `take_authors`, which is never
 * read for display.
 *
 * @property int $id
 * @property string $body
 * @property int|null $spice
 * @property int $hot
 * @property int $cold
 */
class Take extends Model
{
    protected $fillable = ['body', 'spice'];

    /**
     * Takes the user has not voted on and did not write.
     *
     * @param  Builder<Take>  $query
     * @return Builder<Take>
     */
    public function scopeUnseenBy(Builder $query, int $userId): Builder
    {
        return $query
            ->whereNotIn('id', DB::table('votes')->select('take_id')->where('voter_id', $userId))
            ->whereNotIn('id', DB::table('take_authors')->select('take_id')->where('author_id', $userId));
    }

    public function totalVotes(): int
    {
        return $this->hot + $this->cold;
    }

    /** Share of voters who agreed, 0–100. */
    public function agreePercent(): int
    {
        $total = $this->totalVotes();

        return $total === 0 ? 0 : (int) round(100 * $this->hot / $total);
    }
}
