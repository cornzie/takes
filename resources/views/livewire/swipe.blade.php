<div class="mx-auto flex w-full max-w-md flex-col gap-6">
    <div>
        <flux:heading size="xl">Hot or not?</flux:heading>
        <flux:text>Swipe right to agree, left to disagree. Nobody sees how you voted.</flux:text>
    </div>

    @if ($lastResult)
        <div wire:key="result-{{ md5($lastResult['body'].$votesCast) }}" class="rounded-xl border border-zinc-200 p-4 text-sm dark:border-zinc-700">
            <span class="font-semibold">{{ $lastResult['percent'] }}% agreed</span>
            <span class="text-zinc-500">· {{ $lastResult['total'] }} {{ Str::plural('vote', $lastResult['total']) }} · you {{ $lastResult['agreed'] ? 'agreed' : 'disagreed' }}</span>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-sky-500/30">
                <div class="h-full bg-orange-500" style="width: {{ $lastResult['percent'] }}%"></div>
            </div>
        </div>
    @endif

    @if ($take)
        <div
            wire:key="take-{{ $take->id }}"
            x-data="{ dx: 0, startX: null, sending: false,
                send(agree) { if (this.sending) return; this.sending = true; this.dx = agree ? 600 : -600; $wire.vote({{ $take->id }}, agree) },
                key(e, agree) { if (e.repeat || e.target.closest('input, textarea, select, [contenteditable]')) return; this.send(agree) },,
                down(e) { this.startX = e.clientX },
                move(e) { if (this.startX !== null) this.dx = e.clientX - this.startX },
                up() { if (this.startX === null) return; this.startX = null;
                       if (Math.abs(this.dx) > 100) this.send(this.dx > 0); else this.dx = 0 } }"
            x-on:keydown.right.window="key($event, true)"
            x-on:keydown.left.window="key($event, false)"
            x-on:pointerdown="down($event)"
            x-on:pointermove.window="move($event)"
            x-on:pointerup.window="up()"
            :style="`transform: translateX(${dx}px) rotate(${dx / 20}deg); transition: ${startX === null ? 'transform .25s' : 'none'}`"
            class="relative cursor-grab touch-none select-none rounded-2xl bg-gradient-to-br from-orange-500 to-rose-600 p-8 text-white shadow-xl active:cursor-grabbing"
        >
            <div class="absolute end-4 top-4 rounded bg-white/90 px-2 py-0.5 text-xs font-bold text-emerald-600" x-show="dx > 40">AGREE</div>
            <div class="absolute start-4 top-4 rounded bg-white/90 px-2 py-0.5 text-xs font-bold text-sky-600" x-show="dx < -40">NOPE</div>
            @if ($take->spice)
                <div class="mb-4 text-sm" title="Spice {{ $take->spice }}/5">{{ str_repeat('🌶️', $take->spice) }}</div>
            @endif
            <p class="text-2xl font-semibold leading-snug">{{ $take->body }}</p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <flux:button wire:click="vote({{ $take->id }}, false)" wire:loading.attr="disabled" icon="hand-thumb-down">Disagree</flux:button>
            <flux:button wire:click="vote({{ $take->id }}, true)" wire:loading.attr="disabled" variant="primary" icon="hand-thumb-up">Agree</flux:button>
        </div>
    @else
        <div class="rounded-2xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600">
            <flux:heading>You've voted on every take.</flux:heading>
            <flux:text class="mt-2">Post one of your own, or check your twins.</flux:text>
        </div>
    @endif

    <livewire:post-take />
</div>
