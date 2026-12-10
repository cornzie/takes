<?php

namespace Tests\Feature;

use App\Livewire\Hottest;
use App\Models\Take;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HottestTest extends TestCase
{
    use RefreshDatabase;

    public function test_most_divisive_take_ranks_first(): void
    {
        $lopsided = Take::create(['body' => 'Everyone agrees']);
        $lopsided->forceFill(['hot' => 10, 'cold' => 0])->save();
        $split = Take::create(['body' => 'Split down the middle']);
        $split->forceFill(['hot' => 5, 'cold' => 5])->save();

        Livewire::actingAs(User::factory()->create())->test(Hottest::class)
            ->assertSeeInOrder(['Split down the middle', 'Everyone agrees']);
    }

    public function test_realtime_event_shows_new_take(): void
    {
        Livewire::actingAs(User::factory()->create())->test(Hottest::class)
            ->dispatch('take-posted', body: 'Fresh take')
            ->assertSee('New take just dropped')
            ->assertSee('Fresh take');
    }
}
