<?php

namespace Tests\Feature;

use App\Livewire\Twins;
use App\Models\Take;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class TwinsTest extends TestCase
{
    use RefreshDatabase;

    public function test_twin_name_shows_only_after_both_reveal(): void
    {
        [$me, $twin, $other] = User::factory()->count(3)->create();

        foreach (range(1, 6) as $n) {
            $take = Take::create(['body' => "Take {$n}"]);
            DB::table('votes')->insert([
                ['take_id' => $take->id, 'voter_id' => $me->id, 'agree' => true],
                ['take_id' => $take->id, 'voter_id' => $twin->id, 'agree' => true],
                ['take_id' => $take->id, 'voter_id' => $other->id, 'agree' => false],
            ]);
        }

        $page = Livewire::actingAs($me)->test(Twins::class)
            ->assertSee('100%')
            ->assertSee('0%')
            ->assertDontSee($twin->name)
            ->call('reveal', $twin->id)
            ->assertSee('Waiting for them');

        DB::table('reveals')->insert(['requester_id' => $twin->id, 'target_id' => $me->id]);

        $page->call('$refresh')->assertSee($twin->name)->assertDontSee($other->name);
    }

    public function test_cannot_request_reveal_of_someone_you_did_not_match(): void
    {
        [$me, $stranger] = User::factory()->count(2)->create();

        Livewire::actingAs($me)->test(Twins::class)
            ->assertSee('No twin yet')
            ->call('reveal', $stranger->id);

        $this->assertDatabaseCount('reveals', 0);
    }
}
