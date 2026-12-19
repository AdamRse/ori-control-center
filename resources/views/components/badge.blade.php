{{-- Status badge. Levels: ok | warn | crit | neutral --}}
@props(['level' => 'neutral'])
@php
    $classes = [
        'ok' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
        'warn' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
        'crit' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
        'neutral' => 'bg-slate-500/15 text-slate-700 dark:text-slate-300',
    ][$level] ?? 'bg-slate-500/15 text-slate-700 dark:text-slate-300';
@endphp
<span {{ $attributes->class("inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {$classes}") }}>{{ $slot }}</span>
