{{-- Sidebar: drawer on mobile/tablet, collapsible to icons on desktop (state: resources/js/components/appShell.js) --}}
@php
    $nav = [
        ['dashboard', 'Tableau de bord', 'layout-dashboard'],
        ['docker', 'Docker', 'box'],
        ['services', 'Services', 'server'],
        ['alerts', 'Alertes', 'bell'],
        ['settings', 'Réglages', 'settings'],
    ];
@endphp
<aside x-bind:class="{ 'translate-x-0!': drawer, 'lg:w-[4.5rem]': collapsed, 'lg:w-64': !collapsed }"
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-emerald-500/20 bg-white/40 backdrop-blur-xl transition-all max-lg:bg-white/90 lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0 dark:bg-black/40 max-lg:dark:bg-slate-950/95">
    {{-- Brand + close button (mobile) --}}
    <div class="flex h-16 items-center gap-2 px-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-500 text-white shadow-lg shadow-emerald-500/50"><x-icon name="cpu" class="size-5" /></span>
        <span x-bind:class="collapsed && 'lg:hidden'" class="font-semibold whitespace-nowrap">Ori Control</span>
        <button type="button" x-on:click="closeDrawer()" class="ml-auto lg:hidden" aria-label="Fermer le menu"><x-icon name="x" class="size-5" /></button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 space-y-1 px-3" aria-label="Navigation principale">
        @foreach ($nav as [$route, $label, $icon])
            @php($active = request()->routeIs($route))
            <a href="{{ route($route) }}" title="{{ $label }}" @if ($active) aria-current="page" @endif
                @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium whitespace-nowrap transition',
                    'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/40 dark:text-emerald-300' => $active,
                    'text-slate-600 hover:bg-emerald-500/10 dark:text-slate-400' => ! $active,
                ])>
                <x-icon :name="$icon" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Collapse toggle (desktop) --}}
    <button type="button" x-on:click="toggleCollapsed()" x-bind:aria-expanded="!collapsed"
        class="m-3 hidden items-center gap-3 rounded-xl px-3 py-2 text-sm text-slate-600 hover:bg-emerald-500/10 lg:flex dark:text-slate-400">
        <x-icon name="panel-left" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">Réduire</span>
    </button>
</aside>
