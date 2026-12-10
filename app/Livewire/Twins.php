<?php

namespace App\Livewire;

use App\Support\Matches;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Your twins')]
class Twins extends Component
{
    /**
     * Twin and nemesis rows. No nemesis unless it is less alike than the twin.
     *
     * @return Collection<string, array{other_id: int, shared: int, match_pct: int}>
     */
    private function pair(): Collection
    {
        $matches = Matches::for((int) Auth::id());
        $twin = $matches->first();
        $nemesis = $matches->count() > 1 ? $matches->last() : null;

        if ($twin && $nemesis && $nemesis['match_pct'] >= $twin['match_pct']) {
            $nemesis = null;
        }

        return collect(['twin' => $twin, 'nemesis' => $nemesis])->filter();
    }

    /** Request a reveal by slot, so user ids never reach the page. */
    public function reveal(string $slot): void
    {
        $match = $this->pair()->get($slot);

        if (! $match) {
            return;
        }

        DB::table('reveals')->insertOrIgnore(['requester_id' => Auth::id(), 'target_id' => $match['other_id']]);
    }

    public function render(): View
    {
        $userId = (int) Auth::id();
        $people = $this->pair()->map(fn (array $m) => [
            'shared' => $m['shared'],
            'pct' => $m['match_pct'],
            'requested' => DB::table('reveals')->where(['requester_id' => $userId, 'target_id' => $m['other_id']])->exists(),
            'name' => Matches::revealedName($userId, $m['other_id']),
        ]);

        return view('livewire.twins', [
            'people' => $people,
            'votesCast' => DB::table('votes')->where('voter_id', $userId)->count(),
        ]);
    }
}
