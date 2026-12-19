{{-- Button (or link if href). Variants: primary | secondary | danger | ghost --}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])
@php
    $classes = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500 disabled:pointer-events-none disabled:opacity-50 '.([
        'primary' => 'bg-emerald-500 text-white shadow-lg shadow-emerald-500/40 hover:bg-emerald-600',
        'secondary' => 'bg-white/50 text-slate-800 ring-1 ring-emerald-500/30 hover:bg-white/80 dark:bg-white/10 dark:text-slate-100 dark:hover:bg-white/15',
        'danger' => 'bg-rose-500 text-white shadow-lg shadow-rose-500/40 hover:bg-rose-600',
        'ghost' => 'text-slate-700 hover:bg-emerald-500/10 dark:text-slate-300',
    ][$variant] ?? '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
