{{-- Stat tile: neon ring gauge (if percent given) with value + unit, colored by level (ok|warn|crit). --}}
@props(['label', 'value', 'unit' => '', 'level' => 'ok', 'percent' => null])
@php
    $level = in_array($level, ['ok', 'warn', 'crit'], true) ? $level : 'ok';
    $color = ['ok' => 'text-emerald-500 dark:text-emerald-400', 'warn' => 'text-amber-500', 'crit' => 'text-rose-500'][$level];
    $percent = $percent === null ? null : max(0, min(100, (float) $percent));
@endphp
<div data-level="{{ $level }}" {{ $attributes->class('flex flex-col items-center rounded-2xl border border-emerald-500/20 bg-white/45 p-4 text-center shadow-[0_0_30px_-12px] shadow-emerald-500/40 backdrop-blur-xl dark:bg-emerald-950/20') }}>
    {{-- Gauge + value --}}
    <div class="relative grid size-24 place-items-center">
        @if ($percent !== null)
            <svg viewBox="0 0 36 36" class="absolute inset-0 size-full -rotate-90 drop-shadow-[0_0_6px_currentColor] {{ $color }}" role="img" aria-label="{{ $label }} : {{ str_replace('.', ',', (string) round($percent)) }} %">
                <circle cx="18" cy="18" r="15.9155" fill="none" class="stroke-slate-900/10 dark:stroke-white/10" stroke-width="1.8" />
                <circle cx="18" cy="18" r="15.9155" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-dasharray="{{ $percent }} 100" />
            </svg>
        @endif
        <p class="relative leading-tight">
            <span @class(['block text-xl font-semibold tabular-nums', $color => $level !== 'ok'])>{{ $value }}</span>
            @if ($unit !== '')
                <span class="text-xs opacity-60">{{ $unit }}</span>
            @endif
        </p>
    </div>

    {{-- Label --}}
    <p class="mt-2 text-sm opacity-75">{{ $label }}</p>
</div>
