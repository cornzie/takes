{{--
    Battleground map: every ranked take placed by how the vote splits (x) and how
    many counted votes it has (y). The 40–60% band is the battleground. The top
    five are picked out in white with their rank (emphasis); the rest are gray.
    Hover/focus any dot for its take; the same data is in the table below.
--}}
@php
    $W = 640; $H = 300; $L = 44; $R = 16; $T = 40; $B = 40;
    $pw = $W - $L - $R; $ph = $H - $T - $B;
    // A scatter needn't start at zero: fit the vote axis to the data, with a
    // vote of headroom each side so dots never sit on the frame.
    $lo = max(0, $minVotes - 1);
    $hi = max($lo + 2, $maxVotes + 1);
    $x = fn (int $pct) => $L + $pct / 100 * $pw;
    $y = fn (int $votes) => $T + $ph - (($votes - $lo) / ($hi - $lo)) * $ph;
    $rank = array_flip($topIds);
@endphp

{{-- Keyed to the data: when a poll changes it, the map is rebuilt and any open tooltip goes with it. --}}
<section wire:key="map-{{ md5(json_encode($points)) }}" class="viz rounded-2xl border border-zinc-700/70 bg-zinc-900/60 p-4 sm:p-6"
         x-data="{ tip: null }">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <flux:heading>Battleground map</flux:heading>
        <flux:text class="text-xs">Each dot is a take. The closer to the middle and the higher up, the hotter.</flux:text>
    </div>

    <div class="relative mt-4">
        <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full overflow-visible" role="group"
             aria-label="Map of {{ $points->count() }} ranked takes by agree percentage and votes. The same data is in the table below.">
            {{-- The battleground band --}}
            <rect x="{{ $x(40) }}" y="{{ $T }}" width="{{ $x(60) - $x(40) }}" height="{{ $ph }}" fill="#f97316" fill-opacity="0.08" />
            <text x="{{ $x(50) }}" y="{{ $T - 14 }}" text-anchor="middle" class="fill-orange-300 text-[11px] font-semibold uppercase tracking-widest">The Battleground</text>

            {{-- Recessive grid and axes --}}
            @foreach ([0, 25, 50, 75, 100] as $tick)
                <line x1="{{ $x($tick) }}" x2="{{ $x($tick) }}" y1="{{ $T }}" y2="{{ $T + $ph }}" stroke="var(--grid)" stroke-width="{{ $tick === 50 ? 1.5 : 1 }}" stroke-dasharray="{{ $tick === 50 ? '' : '2 4' }}" />
                <text x="{{ $x($tick) }}" y="{{ $T + $ph + 16 }}" text-anchor="middle" class="fill-zinc-400 text-[11px]">{{ $tick }}%</text>
            @endforeach
            @foreach (array_unique([$lo, (int) round(($lo + $hi) / 2), $hi]) as $v)
                <line x1="{{ $L }}" x2="{{ $L + $pw }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}" stroke="var(--grid)" stroke-dasharray="2 4" />
                <text x="{{ $L - 8 }}" y="{{ $y($v) + 4 }}" text-anchor="end" class="fill-zinc-400 text-[11px]">{{ $v }}</text>
            @endforeach
            <text x="{{ $L }}" y="{{ $H - 4 }}" class="fill-zinc-500 text-[11px]">← mostly disagree</text>
            <text x="{{ $L + $pw }}" y="{{ $H - 4 }}" text-anchor="end" class="fill-zinc-500 text-[11px]">mostly agree →</text>
            <text transform="translate(12 {{ $T + $ph / 2 }}) rotate(-90)" text-anchor="middle" class="fill-zinc-500 text-[11px]">votes</text>

            {{-- Gray context dots first, top five drawn last so they sit on top --}}
            @foreach ($points->sortBy(fn ($p) => isset($rank[$p['id']]) ? 1 : 0) as $p)
                @php($isTop = isset($rank[$p['id']]))
                @php($cx = $x($p['agree_pct']))
                @php($cy = $y($p['total']))
                <g wire:key="dot-{{ $p['id'] }}" tabindex="0" role="img" class="group cursor-pointer outline-none"
                   aria-label="{{ $p['body'] }}: {{ $p['heat'] }} degrees, {{ $p['agree_pct'] }}% agree, {{ $p['total'] }} votes"
                   x-on:mouseenter="tip = @js(['x' => $cx / $W * 100, 'y' => $cy / $H * 100, 'body' => $p['body'], 'agree' => $p['agree_pct'], 'votes' => $p['total'], 'heat' => $p['heat']])"
                   x-on:focus="tip = @js(['x' => $cx / $W * 100, 'y' => $cy / $H * 100, 'body' => $p['body'], 'agree' => $p['agree_pct'], 'votes' => $p['total'], 'heat' => $p['heat']])"
                   x-on:mouseleave="tip = null" x-on:blur="tip = null">
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="12" fill="transparent" />
                    {{-- Visible keyboard focus --}}
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="13" fill="none" stroke="#fdba74" stroke-width="2" class="opacity-0 group-focus-visible:opacity-100" />
                    @if ($isTop)
                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="9" fill="#fafafa" stroke="#18181b" stroke-width="2" />
                        <text x="{{ $cx }}" y="{{ $cy + 3.5 }}" text-anchor="middle" class="pointer-events-none fill-zinc-900 text-[10px] font-bold">{{ $rank[$p['id']] + 1 }}</text>
                    @else
                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="5" fill="#71717a" stroke="#18181b" stroke-width="2" />
                    @endif
                </g>
            @endforeach
        </svg>

        {{-- Tooltip: value first, then the take. Text set with x-text (escaped). --}}
        <div x-show="tip" x-cloak x-transition.opacity
             class="pointer-events-none absolute z-10 w-64 -translate-x-1/2 -translate-y-[calc(100%+14px)] rounded-lg border border-zinc-700 bg-zinc-950/95 p-3 text-xs shadow-xl"
             :style="tip && `left: ${tip.x}%; top: ${tip.y}%`">
            <div class="flex items-baseline gap-2">
                <span class="text-base font-bold text-white" x-text="tip ? tip.heat + '°' : ''"></span>
                <span class="text-zinc-400" x-text="tip ? `${tip.agree}% agree · ${tip.votes} votes` : ''"></span>
            </div>
            <p class="mt-1 text-zinc-200" x-text="tip ? tip.body : ''"></p>
        </div>
    </div>

    <details class="mt-4 text-sm">
        <summary class="cursor-pointer text-zinc-400 hover:text-zinc-200">Show as a table</summary>
        <table class="mt-3 w-full text-left text-xs">
            <thead class="text-zinc-400">
                <tr><th class="py-1 pr-3 font-medium">Take</th><th class="py-1 pr-3 text-right font-medium">Heat</th><th class="py-1 pr-3 text-right font-medium">Agree</th><th class="py-1 text-right font-medium">Votes</th></tr>
            </thead>
            <tbody class="text-zinc-200">
                @foreach ($points as $p)
                    <tr wire:key="row-{{ $p['id'] }}" class="border-t border-zinc-800">
                        <td class="py-1.5 pr-3">{{ $p['body'] }}</td>
                        <td class="py-1.5 pr-3 text-right tabular-nums">{{ $p['heat'] }}°</td>
                        <td class="py-1.5 pr-3 text-right tabular-nums">{{ $p['agree_pct'] }}%</td>
                        <td class="py-1.5 text-right tabular-nums">{{ $p['total'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
</section>
