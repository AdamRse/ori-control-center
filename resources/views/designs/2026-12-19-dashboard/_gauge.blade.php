{{-- Ring gauge of a tile. Params: $tile (see _mock.php), $size (sm|md|lg) --}}
@php
    $size ??= 'md';
    $stroke = ['ok' => 'text-emerald-500 dark:text-emerald-400', 'warn' => 'text-amber-500', 'crit' => 'text-rose-500'][$tile['level']];
    $box = ['sm' => 'size-14', 'md' => 'size-24', 'lg' => 'size-36'][$size];
@endphp
<div class="relative {{ $box }} shrink-0">
    <svg viewBox="0 0 36 36" class="size-full -rotate-90 drop-shadow-[0_0_6px_currentColor] {{ $stroke }}" aria-hidden="true">
        <circle cx="18" cy="18" r="15.9155" fill="none" class="stroke-slate-900/10 dark:stroke-white/10" stroke-width="{{ $size === 'sm' ? 3 : 1.8 }}" />
        @if ($tile['pct'] !== null)
            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="currentColor" stroke-width="{{ $size === 'sm' ? 3 : 1.8 }}" stroke-linecap="round" stroke-dasharray="{{ $tile['pct'] }} 100" />
        @endif
    </svg>
    @if ($size !== 'sm')
        <p class="absolute inset-0 grid place-content-center text-center leading-tight">
            <span @class(['font-semibold tabular-nums', 'text-xl' => $size === 'md', 'text-3xl' => $size === 'lg', $stroke => $tile['level'] !== 'ok'])>{{ $tile['value'] }}</span>
            <span class="text-xs opacity-60">{{ $tile['unit'] }}</span>
        </p>
    @endif
</div>
