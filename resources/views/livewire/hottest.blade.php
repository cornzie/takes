{{--
    The Battleground: the most divisive takes right now.
    Color job = polarity (agree vs disagree): a diverging pair, orange (agree) and
    blue (disagree), validated for colorblind separation and contrast on the dark
    surfaces. Text always uses text colors; the bars only carry the split.
--}}
<div wire:poll.10s class="mx-auto flex w-full max-w-4xl flex-col gap-8">
    <style>
        .viz { --agree: #e76624; --disagree: #338ced; --grid: #3f3f46; --muted: #a1a1aa; }
    </style>

    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">The Battleground</flux:heading>
            <flux:text>The takes splitting the room right now. Heat is highest near 50/50, with lots of votes, and fades over a day.</flux:text>
        </div>
        <div class="viz flex items-center gap-4 text-xs text-zinc-400" aria-hidden="true">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background: var(--agree)"></span>Agree</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background: var(--disagree)"></span>Disagree</span>
        </div>
    </header>

    @if ($justPosted)
        <div wire:key="just-{{ $alerts }}" x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition
             class="rounded-xl border border-orange-300 bg-orange-50 p-4 text-sm text-orange-900 dark:border-orange-700 dark:bg-orange-950 dark:text-orange-100">
            <span class="font-semibold">New take just dropped:</span> “{{ $justPosted }}”
        </div>
    @endif

    @if ($top->isEmpty())
        <div class="rounded-2xl border border-dashed border-zinc-600 p-10 text-center">
            <flux:heading>No battles yet.</flux:heading>
            <flux:text class="mt-2">A take needs {{ \App\Support\HeatRanking::MIN_TAKE_VOTES }} votes from regular voters to enter the Battleground.</flux:text>
            <flux:button class="mt-4" variant="primary" :href="route('swipe')" wire:navigate>Go swipe</flux:button>
        </div>
    @else
        @php($hero = $top->first())

        {{-- #1: the hero. One hero figure per view: its heat. --}}
        <section wire:key="hero-{{ $hero['id'] }}" class="viz relative overflow-hidden rounded-3xl border border-orange-500/30 bg-gradient-to-br from-zinc-900 via-zinc-900 to-orange-950/60 p-6 sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-orange-600/20 blur-3xl" style="opacity: {{ 0.3 + $hero['heat'] / 140 }}"></div>

            <div class="relative flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex-1">
                    <div class="text-xs font-semibold uppercase tracking-widest text-orange-300">#1 hottest take</div>
                    <p class="mt-3 text-2xl font-semibold leading-snug text-white sm:text-3xl">“{{ $hero['body'] }}”</p>
                </div>
                <div class="shrink-0 text-left sm:text-right">
                    <div class="text-6xl font-bold text-white">{{ $hero['heat'] }}°</div>
                    <div class="text-sm text-zinc-400">heat</div>
                </div>
            </div>

            <div class="relative mt-8">
                <x-tug-bar :agree="$hero['agree_pct']" size="lg" />
                <div class="mt-2 flex justify-between text-sm">
                    <span class="font-semibold text-white">{{ $hero['agree_pct'] }}% agree</span>
                    <span class="text-zinc-400">{{ $hero['total'] }} votes</span>
                    <span class="font-semibold text-white">{{ 100 - $hero['agree_pct'] }}% disagree</span>
                </div>
            </div>
        </section>

        {{-- #2–#5: same diverging bar, compact. --}}
        @if ($top->count() > 1)
            <ol class="viz flex flex-col gap-3" start="2">
                @foreach ($top->slice(1) as $i => $take)
                    <li wire:key="top-{{ $take['id'] }}" class="grid grid-cols-[2rem_1fr_auto] items-center gap-x-4 gap-y-2 rounded-2xl border border-zinc-700/70 bg-zinc-900/60 p-4">
                        <span class="text-xl font-bold text-zinc-500">#{{ $i + 1 }}</span>
                        <p class="font-medium text-zinc-100">{{ $take['body'] }}</p>
                        <span class="text-right text-2xl font-bold text-white">{{ $take['heat'] }}°</span>
                        <div class="col-span-3 sm:col-span-2 sm:col-start-2">
                            <x-tug-bar :agree="$take['agree_pct']" />
                            <div class="mt-1 flex justify-between text-xs text-zinc-400">
                                <span>{{ $take['agree_pct'] }}% agree</span>
                                <span>{{ $take['total'] }} votes</span>
                                <span>{{ 100 - $take['agree_pct'] }}% disagree</span>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif

        @include('livewire.partials.battleground-map', ['points' => $points, 'maxVotes' => $maxVotes, 'minVotes' => $minVotes, 'topIds' => $top->pluck('id')->all()])

        <flux:text class="text-xs">
            A vote only counts once its voter has voted on {{ \App\Support\HeatRanking::MIN_VOTER_VOTES }}+ other takes,
            and a take needs {{ \App\Support\HeatRanking::MIN_TAKE_VOTES }} of them to be ranked. Heat halves every {{ \App\Support\HeatRanking::HALF_LIFE_HOURS }} hours.
        </flux:text>
    @endif

    <div>
        <flux:heading>Fresh out of the oven</flux:heading>
        <ul class="mt-2 flex flex-col gap-1 text-sm">
            @foreach ($fresh as $take)
                <li wire:key="fresh-{{ $take->id }}" class="text-zinc-300">“{{ $take->body }}” <span class="text-zinc-500">· {{ $take->created_at->diffForHumans() }}</span></li>
            @endforeach
        </ul>
    </div>
</div>
