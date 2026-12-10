@props(['agree' => 50, 'size' => 'md'])
{{--
    Diverging bar centred on 50/50: agree pulls from the left, disagree from the
    right, a 2px surface gap between them and a marker at the centre line.
--}}
@php($agree = max(0, min(100, (int) $agree)))
<div {{ $attributes->class(['relative w-full', 'h-4' => $size === 'lg', 'h-2.5' => $size !== 'lg']) }}
     role="img" aria-label="{{ $agree }}% agree, {{ 100 - $agree }}% disagree">
    <div class="flex h-full w-full gap-[2px]">
        <div class="h-full rounded-l-[4px] transition-all duration-700" style="width: calc({{ $agree }}% - 1px); background: var(--agree)"></div>
        <div class="h-full flex-1 rounded-r-[4px] transition-all duration-700" style="background: var(--disagree)"></div>
    </div>
    {{-- The 50/50 line: how close the rope is to the middle is the whole story. --}}
    <div class="absolute -top-1 -bottom-1 left-1/2 w-px -translate-x-1/2 bg-white/80"></div>
</div>
