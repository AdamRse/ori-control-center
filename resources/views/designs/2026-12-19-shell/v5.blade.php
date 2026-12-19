{{-- Sarcelle mobile-first — barre d'onglets en bas sur smartphone, rail d'icônes sur tablette --}}
@php
    $nav = [['Tableau de bord', 'Accueil', 'layout-dashboard', true], ['Docker', 'Docker', 'box', false], ['Services', 'Services', 'server', false], ['Alertes', 'Alertes', 'bell', false], ['Réglages', 'Réglages', 'settings', false]];
    $stats = [['Température CPU', '52,3', '°C', 'ok'], ['CPU', '18', '%', 'ok'], ['Mémoire', '3,1', 'Go', 'warn'], ['Disque /', '87', '%', 'crit'], ['Réseau ↓', '1,24', 'Mo/s', 'ok'], ['Charge', '0,42', '', 'ok']];
    $containers = [['ori-control-center', 'En marche', 'ok'], ['nginx-proxy', 'En marche', 'ok'], ['pihole', 'En marche', 'ok'], ['backup', 'Arrêté', 'crit']];
    $chip = ['ok' => 'bg-teal-500/10 text-teal-700 dark:text-teal-300', 'warn' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300', 'crit' => 'bg-red-500/15 text-red-700 dark:text-red-300'];
    $chipLabel = ['ok' => 'Normal', 'warn' => 'Élevé', 'crit' => 'Critique'];
@endphp
<x-layouts.base title="V5 · Sarcelle mobile-first">
    <div x-data="appShell" class="flex min-h-dvh">
        {{-- Sidebar: icon rail on tablet, collapsible on desktop, hidden on smartphone --}}
        <aside x-bind:class="collapsed ? 'lg:w-[4.5rem]' : 'lg:w-60'"
            class="sticky top-0 hidden h-dvh w-[4.5rem] shrink-0 flex-col border-r border-slate-200 bg-white transition-all md:flex dark:border-slate-800 dark:bg-slate-900">
            <div class="flex h-16 items-center justify-center gap-2 px-4 lg:justify-start">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-teal-600 text-white"><x-icon name="cpu" class="size-5" /></span>
                <span x-bind:class="collapsed && 'lg:hidden'" class="hidden font-semibold lg:inline">Ori Control</span>
            </div>
            <nav class="flex-1 space-y-1 px-3">
                @foreach ($nav as [$label, $short, $icon, $active])
                    <a href="#" title="{{ $label }}" @class(['flex items-center justify-center gap-3 rounded-full px-3 py-2.5 text-sm font-medium lg:justify-start', 'bg-teal-600 text-white' => $active, 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' => ! $active])>
                        <x-icon :name="$icon" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'" class="hidden lg:inline">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
            <button type="button" x-on:click="toggleCollapsed()" class="m-3 hidden items-center gap-3 rounded-full px-3 py-2.5 text-sm text-slate-500 hover:bg-slate-100 lg:flex dark:hover:bg-slate-800">
                <x-icon name="panel-left" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">Réduire</span>
            </button>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col pb-20 md:pb-0">
            {{-- Header: hostname, theme, logout --}}
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 bg-slate-50/90 px-4 backdrop-blur lg:px-8 dark:bg-slate-950/90">
                <span class="grid size-9 place-items-center rounded-full bg-teal-600 text-white md:hidden"><x-icon name="cpu" class="size-5" /></span>
                <div class="min-w-0">
                    <p class="truncate font-semibold">ori-pi</p>
                    <p class="flex items-center gap-1 text-xs text-teal-700 dark:text-teal-400"><span class="size-1.5 rounded-full bg-teal-500"></span>En ligne · 12 j</p>
                </div>
                <x-theme-switcher class="ml-auto rounded-full! [&_button]:rounded-full!" />
                <button type="button" class="rounded-full p-2.5 text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-800" title="Déconnexion" aria-label="Déconnexion"><x-icon name="log-out" class="size-5" /></button>
            </header>

            {{-- Content: dashboard mock --}}
            <main class="space-y-5 px-4 py-2 lg:px-8">
                <h1 class="text-2xl font-bold">Tableau de bord</h1>

                {{-- Stat tiles: horizontal scroll on smartphone --}}
                <div class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-1 md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0 xl:grid-cols-6">
                    @foreach ($stats as [$label, $value, $unit, $level])
                        <div class="min-w-40 snap-start rounded-3xl bg-white p-4 shadow-sm md:min-w-0 dark:bg-slate-900">
                            <p class="text-sm text-slate-500 dark:text-slate-400">{{ $label }}</p>
                            <p class="mt-1 text-3xl font-bold tabular-nums">{{ $value }}<span class="ml-1 text-base font-medium text-slate-400">{{ $unit }}</span></p>
                            <span class="mt-2 inline-block rounded-full px-2.5 py-0.5 text-xs font-medium {{ $chip[$level] }}">{{ $chipLabel[$level] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    {{-- Chart card --}}
                    <section class="rounded-3xl bg-white p-5 shadow-sm lg:col-span-2 dark:bg-slate-900">
                        <div class="mb-3 flex items-center justify-between"><h2 class="font-semibold">CPU</h2><span class="rounded-full bg-slate-100 px-3 py-1 text-xs dark:bg-slate-800">24 h ▾</span></div>
                        <svg viewBox="0 0 300 80" class="h-40 w-full text-teal-500" preserveAspectRatio="none"><path fill="currentColor" fill-opacity=".15" d="M0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48 V80 H0Z" /><polyline fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" vector-effect="non-scaling-stroke" points="0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48" /></svg>
                    </section>

                    {{-- Containers card --}}
                    <section class="rounded-3xl bg-white p-5 shadow-sm dark:bg-slate-900">
                        <h2 class="mb-3 font-semibold">Conteneurs</h2>
                        <ul class="space-y-3">
                            @foreach ($containers as [$name, $state, $level])
                                <li class="flex items-center gap-3 text-sm"><span class="grid size-9 place-items-center rounded-full bg-slate-100 dark:bg-slate-800"><x-icon name="box" class="size-4" /></span><span class="flex-1 truncate">{{ $name }}</span><span class="rounded-full px-2.5 py-0.5 text-xs {{ $chip[$level] }}">{{ $state }}</span></li>
                            @endforeach
                        </ul>
                    </section>
                </div>
            </main>
        </div>

        {{-- Bottom tab bar: smartphone only --}}
        <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden dark:border-slate-800 dark:bg-slate-900/95">
            @foreach ($nav as [$label, $short, $icon, $active])
                <a href="#" @class(['flex flex-col items-center gap-1 py-2 text-[0.7rem] font-medium', 'text-teal-600 dark:text-teal-400' => $active, 'text-slate-500' => ! $active])>
                    <span @class(['rounded-full px-4 py-1', 'bg-teal-500/15' => $active])><x-icon :name="$icon" class="size-5" /></span>{{ $short }}
                </a>
            @endforeach
        </nav>
    </div>
</x-layouts.base>
