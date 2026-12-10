<?php

namespace App\Livewire;

use App\Models\Take;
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
        $this->validate();
        $userId = (int) Auth::id();

        if ($this->postedCount() >= self::MAX_PER_USER) {
            $this->addError('body', 'You can post up to '.self::MAX_PER_USER.' takes.');

            return;
        }

        DB::transaction(function () use ($userId) {
            $take = Take::create(['body' => trim($this->body)]);
            DB::table('take_authors')->insert(['take_id' => $take->id, 'author_id' => $userId]);
        });

        $this->reset('body');
        $this->posted = true;
    }

    public function render()
    {
        return view('livewire.post-take', ['remaining' => max(0, self::MAX_PER_USER - $this->postedCount())]);
    }

    private function postedCount(): int
    {
        return DB::table('take_authors')->where('author_id', Auth::id())->count();
    }
}
