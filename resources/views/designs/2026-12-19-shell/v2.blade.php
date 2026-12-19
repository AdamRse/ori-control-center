{{-- Console bleu ciel — sidebar toujours sombre, chiffres monospace, mini-graphes --}}
@php
    $nav = [['Tableau de bord', 'layout-dashboard', true], ['Docker', 'box', false], ['Services', 'server', false], ['Alertes', 'bell', false], ['Réglages', 'settings', false]];
    $stats = [['Temp. CPU', '52.3', '°C', 'ok', '0,30 15,28 30,25 45,27 60,20 75,22 90,18'], ['CPU', '18', '%', 'ok', '0,25 15,20 30,28 45,15 60,22 75,10 90,20'], ['Mémoire', '3.1', 'Go', 'warn', '0,20 15,18 30,16 45,14 60,12 75,10 90,9'], ['Disque /', '87', '%', 'crit', '0,12 15,12 30,11 45,10 60,8 75,7 90,6'], ['Réseau ↓', '1.24', 'Mo/s', 'ok', '0,28 15,10 30,25 45,22 60,5 75,26 90,18'], ['Load 1m', '0.42', '', 'ok', '0,22 15,24 30,18 45,20 60,26 75,21 90,23']];
    $containers = [['ori-control-center', 'up 12 j', 'ok'], ['nginx-proxy', 'up 12 j', 'ok'], ['pihole', 'up 3 j', 'ok'], ['backup', 'exited', 'crit']];
    $text = ['ok' => 'text-emerald-500', 'warn' => 'text-amber-500', 'crit' => 'text-red-500'];
    $bars = ['ok' => 'bg-emerald-500', 'warn' => 'bg-amber-500', 'crit' => 'bg-red-500'];
@endphp
<x-layouts.base title="V2 · Console bleu ciel" class="bg-slate-100! dark:bg-slate-950!">
    <div x-data="appShell" x-on:keydown.escape.window="closeDrawer()" class="flex min-h-dvh">
        {{-- Mobile overlay --}}
        <div x-show="drawer" x-cloak x-transition.opacity x-on:click="closeDrawer()" class="fixed inset-0 z-30 bg-black/60 lg:hidden"></div>

        {{-- Sidebar: always dark --}}
        <aside x-bind:class="{ 'translate-x-0!': drawer, 'lg:w-16': collapsed, 'lg:w-60': !collapsed }"
            class="fixed inset-y-0 left-0 z-40 flex w-60 -translate-x-full flex-col bg-slate-900 text-slate-300 transition-all lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0 dark:bg-black">
            <div class="flex h-14 items-center gap-2 border-b border-white/10 px-4">
                <x-icon name="cpu" class="size-6 text-sky-400" />
                <span x-bind:class="collapsed && 'lg:hidden'" class="font-mono text-sm font-semibold tracking-wider text-white">OCC</span>
                <button type="button" x-on:click="closeDrawer()" class="ml-auto lg:hidden" aria-label="Fermer le menu"><x-icon name="x" class="size-5" /></button>
            </div>
            <nav class="flex-1 space-y-0.5 py-3">
                @foreach ($nav as [$label, $icon, $active])
                    <a href="#" title="{{ $label }}" @class(['flex items-center gap-3 border-l-2 px-4 py-2.5 text-sm', 'border-sky-400 bg-white/5 text-white' => $active, 'border-transparent hover:bg-white/5 hover:text-white' => ! $active])>
                        <x-icon :name="$icon" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
            <button type="button" x-on:click="toggleCollapsed()" class="hidden items-center gap-3 border-t border-white/10 px-4 py-3 text-sm hover:text-white lg:flex" title="Réduire / déplier">
                <x-icon name="panel-left" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">Réduire</span>
            </button>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Header: hostname + status, theme, logout --}}
            <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white px-4 dark:border-slate-800 dark:bg-slate-900">
                <button type="button" x-on:click="openDrawer()" class="lg:hidden" aria-label="Ouvrir le menu"><x-icon name="menu" class="size-6" /></button>
                <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-60"></span><span class="relative inline-flex size-2.5 rounded-full bg-emerald-500"></span></span>
                <span class="font-mono text-sm font-semibold">ori-pi</span>
                <span class="hidden font-mono text-xs text-slate-500 md:inline">192.168.1.20 · up 12d 04h</span>
                <x-theme-switcher class="ml-auto" />
                <button type="button" class="rounded-md p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white" title="Déconnexion" aria-label="Déconnexion"><x-icon name="log-out" class="size-5" /></button>
            </header>

            {{-- Content: dashboard mock --}}
            <main class="space-y-4 p-4 lg:p-6">
                <div class="flex items-end justify-between">
                    <h1 class="text-lg font-semibold">Tableau de bord</h1>
                    <span class="font-mono text-xs text-sky-600 dark:text-sky-400">● live · 15 s</span>
                </div>

                {{-- Stat tiles with sparkline --}}
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                    @foreach ($stats as [$label, $value, $unit, $level, $points])
                        <div class="relative overflow-hidden rounded-md bg-white p-3 shadow-sm dark:bg-slate-900">
                            <span class="absolute inset-x-0 top-0 h-0.5 {{ $bars[$level] }}"></span>
                            <p class="text-xs tracking-wide text-slate-500 uppercase">{{ $label }}</p>
                            <p class="mt-1 font-mono text-2xl font-semibold tabular-nums {{ $level !== 'ok' ? $text[$level] : '' }}">{{ $value }}<span class="ml-1 text-xs font-normal text-slate-500">{{ $unit }}</span></p>
                            <svg viewBox="0 0 90 32" class="mt-2 h-8 w-full text-sky-500" preserveAspectRatio="none"><polyline fill="none" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke" points="{{ $points }}" /></svg>
                        </div>
                    @endforeach
                </div>

                <div class="grid gap-3 lg:grid-cols-3">
                    {{-- Chart card --}}
                    <section class="rounded-md bg-white p-4 shadow-sm lg:col-span-2 dark:bg-slate-900">
                        <div class="mb-3 flex items-center justify-between">
                            <h2 class="text-sm font-semibold">CPU</h2>
                            <div class="flex gap-1 font-mono text-xs">
                                @foreach (['1h', '6h', '24h', '7j', '30j'] as $p)
                                    <span @class(['rounded px-2 py-1', 'bg-sky-500 text-white' => $p === '24h', 'text-slate-500' => $p !== '24h'])>{{ $p }}</span>
                                @endforeach
                            </div>
                        </div>
                        <svg viewBox="0 0 300 80" class="h-44 w-full text-sky-500" preserveAspectRatio="none"><path fill="currentColor" fill-opacity=".12" d="M0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48 V80 H0Z" /><polyline fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke" points="0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48" /></svg>
                    </section>

                    {{-- Containers card --}}
                    <section class="rounded-md bg-white p-4 shadow-sm dark:bg-slate-900">
                        <h2 class="mb-2 text-sm font-semibold">Conteneurs <span class="font-mono text-xs text-slate-500">3/4</span></h2>
                        <ul class="space-y-1 font-mono text-xs">
                            @foreach ($containers as [$name, $state, $level])
                                <li class="flex items-center gap-2 rounded px-2 py-1.5 hover:bg-slate-50 dark:hover:bg-slate-800"><span class="size-1.5 rounded-full {{ $bars[$level] }}"></span><span class="flex-1 truncate">{{ $name }}</span><span class="text-slate-500">{{ $state }}</span></li>
                            @endforeach
                        </ul>
                        <button type="button" class="mt-3 w-full rounded-md border border-sky-500 px-3 py-1.5 text-sm text-sky-600 hover:bg-sky-50 dark:text-sky-400 dark:hover:bg-sky-500/10">Gérer les conteneurs</button>
                    </section>
                </div>
            </main>
        </div>
    </div>
</x-layouts.base>
