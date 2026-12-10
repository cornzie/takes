<?php

namespace App\Livewire;

use App\Support\Matches;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Your twins')]
class Twins extends Component
{
    #[Computed]
    public function matches(): Collection
    {
        return Matches::for((int) Auth::id());
    }

    /** Twin and nemesis rows. No nemesis unless it is less alike than the twin. */
    #[Computed]
    public function pair(): Collection
    {
        $twin = $this->matches->first();
        $nemesis = $this->matches->count() > 1 ? $this->matches->last() : null;

        if ($twin && $nemesis && (int) $nemesis->match_pct >= (int) $twin->match_pct) {
            $nemesis = null;
        }

        return collect(['twin' => $twin, 'nemesis' => $nemesis])->filter();
    }

    /** Request a reveal by slot, so user ids never reach the page. */
    public function reveal(string $slot): void
    {
        $match = $this->pair->get($slot);

        if (! $match) {
            return;
        }

        DB::table('reveals')->insertOrIgnore(['requester_id' => Auth::id(), 'target_id' => (int) $match->other_id]);
    }

    public function render()
    {
        $userId = (int) Auth::id();
        $people = $this->pair->map(fn (object $m) => [
            'shared' => (int) $m->shared,
            'pct' => (int) $m->match_pct,
            'requested' => DB::table('reveals')->where(['requester_id' => $userId, 'target_id' => $m->other_id])->exists(),
            'name' => Matches::revealedName($userId, (int) $m->other_id),
        ]);

        return view('livewire.twins', [
            'people' => $people,
            'votesCast' => DB::table('votes')->where('voter_id', $userId)->count(),
        ]);
    }
}
