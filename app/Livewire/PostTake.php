<?php

namespace App\Livewire;

use App\Models\Take;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Validate;
use Livewire\Component;

class PostTake extends Component
{
    public const MAX_PER_USER = 3;

    #[Validate('required|string|min:5|max:140')]
    public string $body = '';

    public bool $posted = false;

    public function save(): void
    {
        $this->body = trim($this->body);
        $this->validate();
        $userId = (int) Auth::id();

        $saved = DB::transaction(function () use ($userId) {
            // Lock the user's row so parallel requests can't both pass the limit check.
            User::whereKey($userId)->lockForUpdate()->first();

            if ($this->postedCount() >= self::MAX_PER_USER) {
                return false;
            }

            $take = Take::create(['body' => $this->body]);
            DB::table('take_authors')->insert(['take_id' => $take->id, 'author_id' => $userId]);

            return true;
        });

        if (! $saved) {
            $this->addError('body', 'You can post up to '.self::MAX_PER_USER.' takes.');

            return;
        }

        $this->reset('body');
        $this->posted = true;
    }

    public function render(): View
    {
        return view('livewire.post-take', ['remaining' => max(0, self::MAX_PER_USER - $this->postedCount())]);
    }

    private function postedCount(): int
    {
        return DB::table('take_authors')->where('author_id', Auth::id())->count();
    }
}
