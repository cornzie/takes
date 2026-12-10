<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Your take twins</flux:heading>
        <flux:text>Matched on how you voted. Names stay hidden until you both tap Reveal.</flux:text>
    </div>

    @if ($people->isEmpty())
        <div class="rounded-2xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600">
            <flux:heading>No twin yet.</flux:heading>
            <flux:text class="mt-2">
                You need at least {{ \App\Support\Matches::MIN_SHARED }} votes in common with someone.
                @if ($votesCast < \App\Support\Matches::MIN_SHARED)
                    Vote on {{ \App\Support\Matches::MIN_SHARED - $votesCast }} more {{ Str::plural('take', \App\Support\Matches::MIN_SHARED - $votesCast) }}.
                @endif
            </flux:text>
            <flux:button class="mt-4" variant="primary" :href="route('swipe')" wire:navigate>Keep swiping</flux:button>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($people as $kind => $person)
                <div wire:key="{{ $kind }}" @class([
                    'flex flex-col gap-3 rounded-2xl p-6 text-white shadow-lg',
                    'bg-gradient-to-br from-emerald-500 to-teal-600' => $kind === 'twin',
                    'bg-gradient-to-br from-zinc-700 to-zinc-900' => $kind === 'nemesis',
                ])>
                    <div class="text-sm font-medium uppercase tracking-wide opacity-80">
                        {{ $kind === 'twin' ? 'Take twin' : 'Nemesis' }}
                    </div>
                    <div class="text-5xl font-bold">{{ $person['pct'] }}%</div>
                    <div class="text-sm opacity-80">alike across {{ $person['shared'] }} shared takes</div>

                    @if ($person['name'])
                        <div class="rounded-lg bg-white/20 px-3 py-2 text-lg font-semibold">It's {{ $person['name'] }}!</div>
                    @elseif ($person['requested'])
                        <div class="rounded-lg bg-white/10 px-3 py-2 text-sm">Waiting for them to reveal too…</div>
                    @else
                        <flux:button wire:click="reveal({{ $person['id'] }})" size="sm">Reveal</flux:button>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
