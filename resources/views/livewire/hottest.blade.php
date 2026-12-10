<div wire:poll.10s class="mx-auto flex w-full max-w-3xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Hottest takes</flux:heading>
        <flux:text>The most divisive takes right now: lots of votes, split down the middle. Updates live.</flux:text>
    </div>

    @if ($justPosted)
        <div wire:key="just-{{ md5($justPosted) }}" x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition
             class="rounded-xl border border-orange-300 bg-orange-50 p-4 text-sm text-orange-900 dark:border-orange-700 dark:bg-orange-950 dark:text-orange-100">
            <span class="font-semibold">New take just dropped:</span> “{{ $justPosted }}”
        </div>
    @endif

    <ol class="flex flex-col gap-3">
        @forelse ($takes as $i => $take)
            <li wire:key="hot-{{ $take->id }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-start gap-3">
                    <span class="w-6 shrink-0 text-lg font-bold text-zinc-400">{{ $i + 1 }}</span>
                    <div class="flex-1">
                        <p class="font-medium">{{ $take->body }}</p>
                        <div class="mt-2 flex h-2 overflow-hidden rounded-full">
                            <div class="bg-orange-500" style="width: {{ $take->agreePercent() }}%"></div>
                            <div class="flex-1 bg-sky-500"></div>
                        </div>
                        <div class="mt-1 flex justify-between text-xs text-zinc-500">
                            <span>{{ $take->agreePercent() }}% agree</span>
                            <span>{{ $take->totalVotes() }} {{ Str::plural('vote', $take->totalVotes()) }}</span>
                            <span>{{ 100 - $take->agreePercent() }}% disagree</span>
                        </div>
                    </div>
                </div>
            </li>
        @empty
            <flux:text>No votes yet. Go swipe!</flux:text>
        @endforelse
    </ol>

    <div>
        <flux:heading>Fresh off the press</flux:heading>
        <ul class="mt-2 flex flex-col gap-1 text-sm">
            @foreach ($fresh as $take)
                <li wire:key="fresh-{{ $take->id }}" class="text-zinc-600 dark:text-zinc-300">“{{ $take->body }}” <span class="text-zinc-400">· {{ $take->created_at->diffForHumans() }}</span></li>
            @endforeach
        </ul>
    </div>
</div>
