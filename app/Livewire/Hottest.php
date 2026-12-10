<?php

namespace App\Livewire;

use App\Models\Take;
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
        // "Hottest" = most divisive: lots of votes and close to a 50/50 split.
        $takes = Take::query()
            ->select(['id', 'body', 'spice', 'hot', 'cold'])
            ->whereRaw('hot + cold > 0')
            ->orderByRaw('(hot + cold) - abs(hot - cold) * 2 desc')
            ->orderByRaw('hot + cold desc')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('livewire.hottest', [
            'takes' => $takes,
            'fresh' => Take::query()->select(['id', 'body', 'created_at'])->latest()->limit(5)->get(),
        ]);
    }
}
