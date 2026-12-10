<?php

namespace App\Livewire;

use App\Models\Take;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Swipe')]
class Swipe extends Component
{
    #[Locked]
    public ?int $takeId = null;

    /** @var array{body: string, agreed: bool, percent: int, total: int}|null */
    #[Locked]
    public ?array $lastResult = null;

    public function mount(): void
    {
        $this->nextTake();
    }

    public function vote(int $takeId, bool $agree): void
    {
        // Ignore stale clicks (double click, key repeat) aimed at a card that has already moved on.
        if ($takeId !== $this->takeId) {
            return;
        }

        $userId = (int) Auth::id();
        $take = $this->takeId ? Take::query()->unseenBy($userId)->find($this->takeId) : null;

        if (! $take) {
            $this->nextTake();

            return;
        }

        DB::transaction(function () use ($take, $userId, $agree) {
            $inserted = DB::table('votes')->insertOrIgnore([
                'take_id' => $take->id,
                'voter_id' => $userId,
                'agree' => $agree,
            ]);

            if ($inserted) {
                $take->increment($agree ? 'hot' : 'cold');
            }
        });

        $take->refresh();
        $this->lastResult = [
            'body' => $take->body,
            'agreed' => $agree,
            'percent' => $take->agreePercent(),
            'total' => $take->totalVotes(),
        ];

        $this->nextTake();
    }

    public function render(): View
    {
        return view('livewire.swipe', [
            'take' => $this->takeId ? Take::find($this->takeId) : null,
            'votesCast' => DB::table('votes')->where('voter_id', Auth::id())->count(),
        ]);
    }

    private function nextTake(): void
    {
        $this->takeId = Take::query()->unseenBy((int) Auth::id())->inRandomOrder()->value('id');
    }
}
