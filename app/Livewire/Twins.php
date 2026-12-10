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

    public function reveal(int $otherId): void
    {
        // Only people you actually matched with can be asked.
        if (! $this->matches->contains('other_id', $otherId)) {
            return;
        }

        DB::table('reveals')->insertOrIgnore(['requester_id' => Auth::id(), 'target_id' => $otherId]);
    }

    public function render()
    {
        $userId = (int) Auth::id();
        $matches = $this->matches;
        $people = collect([
            'twin' => $matches->first(),
            'nemesis' => $matches->count() > 1 ? $matches->last() : null,
        ])->filter()->map(fn (object $m) => [
            'id' => (int) $m->other_id,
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
