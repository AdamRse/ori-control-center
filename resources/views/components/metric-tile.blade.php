{{-- Metric tile: label, value + unit (colored by level ok|warn|crit), detail line, sparkline filled by pages/dashboard.js --}}
@props(['metric', 'label', 'value', 'unit' => '', 'sub' => '', 'level' => 'ok'])
@php
    $level = in_array($level, ['ok', 'warn', 'crit'], true) ? $level : 'ok';
    $color = ['ok' => 'text-emerald-500 dark:text-emerald-400', 'warn' => 'text-amber-500', 'crit' => 'text-rose-500'][$level];
@endphp
<div data-metric="{{ $metric }}" data-level="{{ $level }}" {{ $attributes->class('flex flex-col overflow-hidden rounded-2xl border border-emerald-500/20 bg-white/45 p-4 shadow-[0_0_30px_-12px] shadow-emerald-500/40 backdrop-blur-xl dark:bg-emerald-950/20') }}>
    {{-- Label + value --}}
    <p class="text-xs opacity-70">{{ $label }}</p>
    <p @class(['text-2xl font-semibold tabular-nums', $color => $level !== 'ok'])>{{ $value }} @if ($unit !== '')<span class="text-xs font-normal opacity-60">{{ $unit }}</span>@endif</p>
    <p class="min-h-4 truncate text-xs opacity-50">{{ $sub }}</p>

    {{-- Sparkline (last hour) --}}
    <svg data-sparkline viewBox="0 0 100 30" preserveAspectRatio="none" class="-mx-4 -mb-4 mt-auto h-10 w-[calc(100%+2rem)] pt-2 {{ $color }}" aria-hidden="true">
        <polygon fill="currentColor" fill-opacity=".15" points="" />
        <polyline fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke" points="" />
    </svg>
</div>
