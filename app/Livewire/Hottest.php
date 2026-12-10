<?php

namespace App\Livewire;

use App\Models\Take;
use App\Support\HeatRanking;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Hottest')]
class Hottest extends Component
{
    public ?string $justPosted = null;

    public int $alerts = 0;

    /** Pushed from the browser by Supabase Realtime when anyone posts a take. */
    #[On('take-posted')]
    public function takePosted(string $body = ''): void
    {
        $this->justPosted = mb_substr($body, 0, 140);
        $this->alerts++;
    }

    public function render(): View
    {
        $ranked = HeatRanking::ranked();

        return view('livewire.hottest', [
            'top' => $ranked->take(5)->values(),
            // The map plots every ranked take; the top five are picked out by number.
            'points' => $ranked->take(60)->values(),
            'maxVotes' => max(HeatRanking::MIN_TAKE_VOTES, (int) $ranked->max('total')),
            'minVotes' => (int) ($ranked->min('total') ?? HeatRanking::MIN_TAKE_VOTES),
            'fresh' => Take::query()->select(['id', 'body', 'created_at'])->latest()->limit(5)->get(),
        ]);
    }
}
