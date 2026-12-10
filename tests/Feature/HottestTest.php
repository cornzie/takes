<?php

namespace Tests\Feature;

use App\Livewire\Hottest;
use App\Models\Take;
use App\Models\User;
use App\Support\HeatRanking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class HottestTest extends TestCase
{
    use RefreshDatabase;

    /** Regular voters: each has voted on at least MIN_VOTER_VOTES filler takes. */
    private function regulars(int $count): Collection
    {
        $filler = collect(range(1, HeatRanking::MIN_VOTER_VOTES))
            ->map(fn (int $n) => Take::create(['body' => "Filler {$n}"]));

        return User::factory()->count($count)->create()->each(function (User $u) use ($filler) {
            foreach ($filler as $t) {
                DB::table('votes')->insert(['take_id' => $t->id, 'voter_id' => $u->id, 'agree' => true]);
            }
        });
    }

    private function vote(Take $take, Collection $voters, int $agreeing): void
    {
        $voters->values()->each(fn (User $u, int $i) => DB::table('votes')->insert([
            'take_id' => $take->id, 'voter_id' => $u->id, 'agree' => $i < $agreeing,
        ]));
    }

    private function heatOf(Take $take): ?int
    {
        return HeatRanking::compute()->firstWhere('id', $take->id)['heat'] ?? null;
    }

    public function test_an_even_split_beats_a_lopsided_take(): void
    {
        $voters = $this->regulars(10);
        $split = Take::create(['body' => 'Split down the middle']);
        $lopsided = Take::create(['body' => 'Everyone agrees']);
        $this->vote($split, $voters, 5);
        $this->vote($lopsided, $voters, 9);

        $this->assertGreaterThan($this->heatOf($lopsided), $this->heatOf($split));

        Livewire::actingAs($voters->first())->test(Hottest::class)
            ->assertViewHas('top', fn ($top) => $top->first()['body'] === 'Split down the middle')
            // The hero quotes its take in curly quotes; the #2–#5 rows don't.
            ->assertSeeInOrder(['#1 hottest take', '“Split down the middle”', '#2', 'Everyone agrees']);
    }

    public function test_votes_on_the_ranked_take_do_not_count_towards_the_voter_bar(): void
    {
        // Each voter has 4 filler votes + 1 on the target = 5 total, but only 4 elsewhere.
        $filler = collect(range(1, HeatRanking::MIN_VOTER_VOTES - 1))->map(fn (int $n) => Take::create(['body' => "Filler {$n}"]));
        $voters = User::factory()->count(10)->create()->each(function (User $u) use ($filler) {
            foreach ($filler as $t) {
                DB::table('votes')->insert(['take_id' => $t->id, 'voter_id' => $u->id, 'agree' => true]);
            }
        });
        $take = Take::create(['body' => 'Sock puppets']);
        $this->vote($take, $voters, 5);

        $this->assertNull($this->heatOf($take));
    }

    public function test_takes_past_the_window_do_not_rank(): void
    {
        $voters = $this->regulars(10);
        $old = Take::create(['body' => 'Last week']);
        $old->forceFill(['created_at' => now()->subDays(HeatRanking::WINDOW_DAYS)->subHour()])->save();
        $this->vote($old, $voters, 5);

        $this->assertNull($this->heatOf($old));
    }

    public function test_votes_from_drive_by_accounts_do_not_count(): void
    {
        $regulars = $this->regulars(4);
        $driveBys = User::factory()->count(20)->create();
        $take = Take::create(['body' => 'Boosted by fresh accounts']);
        $this->vote($take, $regulars->concat($driveBys), 12);

        // Only the 4 regulars count, which is below the 5-vote minimum.
        $this->assertNull($this->heatOf($take));
    }

    public function test_a_take_needs_enough_counted_votes(): void
    {
        $voters = $this->regulars(HeatRanking::MIN_TAKE_VOTES);
        $tiny = Take::create(['body' => 'One each']);
        $this->vote($tiny, $voters->take(2), 1);
        $enough = Take::create(['body' => 'Enough votes']);
        $this->vote($enough, $voters, 2);

        $this->assertNull($this->heatOf($tiny));
        $this->assertNotNull($this->heatOf($enough));
    }

    public function test_heat_fades_with_age(): void
    {
        $voters = $this->regulars(10);
        $fresh = Take::create(['body' => 'Fresh']);
        $old = Take::create(['body' => 'A day old']);
        $old->forceFill(['created_at' => now()->subHours(HeatRanking::HALF_LIFE_HOURS)])->save();
        $this->vote($fresh, $voters, 5);
        $this->vote($old, $voters, 5);

        $this->assertEqualsWithDelta($this->heatOf($fresh) / 2, $this->heatOf($old), 1);
    }

    public function test_empty_state_and_realtime_alert(): void
    {
        Livewire::actingAs(User::factory()->create())->test(Hottest::class)
            ->assertSee('No battles yet')
            ->dispatch('take-posted', body: 'Fresh take')
            ->assertSee('New take just dropped')
            ->assertSee('Fresh take');
    }
}
