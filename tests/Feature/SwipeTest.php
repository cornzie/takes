<?php

namespace Tests\Feature;

use App\Livewire\PostTake;
use App\Livewire\Swipe;
use App\Models\Take;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SwipeTest extends TestCase
{
    use RefreshDatabase;

    public function test_voting_records_the_vote_and_shows_the_split(): void
    {
        $user = User::factory()->create();
        $take = Take::create(['body' => 'Tabs beat spaces']);

        Livewire::actingAs($user)->test(Swipe::class)
            ->assertSee('Tabs beat spaces')
            ->call('vote', $take->id, true)
            ->assertSet('lastResult.percent', 100)
            ->assertSet('takeId', null);

        $this->assertDatabaseHas('votes', ['take_id' => $take->id, 'voter_id' => $user->id, 'agree' => true]);
        $this->assertSame(1, $take->fresh()->hot);
    }

    public function test_a_stale_vote_for_another_take_is_ignored(): void
    {
        $user = User::factory()->create();
        Take::create(['body' => 'First']);
        $other = Take::create(['body' => 'Second']);
        $component = Livewire::actingAs($user)->test(Swipe::class);
        $staleId = $component->get('takeId') === $other->id ? $other->id - 1 : $other->id;

        $component->call('vote', $staleId, true);

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_own_takes_are_not_shown_for_voting(): void
    {
        $user = User::factory()->create();
        $take = Take::create(['body' => 'My own take']);
        DB::table('take_authors')->insert(['take_id' => $take->id, 'author_id' => $user->id]);

        Livewire::actingAs($user)->test(Swipe::class)->assertSet('takeId', null);
    }

    public function test_posting_a_take_records_the_author_privately(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(PostTake::class)
            ->set('body', 'Standups should be async')
            ->call('save')
            ->assertHasNoErrors();

        $take = Take::where('body', 'Standups should be async')->firstOrFail();
        $this->assertDatabaseHas('take_authors', ['take_id' => $take->id, 'author_id' => $user->id]);
    }

    public function test_posting_is_limited_per_user(): void
    {
        $user = User::factory()->create();
        $component = Livewire::actingAs($user)->test(PostTake::class);

        foreach (range(1, PostTake::MAX_PER_USER) as $n) {
            $component->set('body', "Take number {$n}")->call('save')->assertHasNoErrors();
        }

        $component->set('body', 'One too many')->call('save')->assertHasErrors('body');
        $this->assertSame(PostTake::MAX_PER_USER, Take::count());
    }
}
