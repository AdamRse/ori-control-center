{{-- Ardoise & émeraude — classique, sidebar claire bordée --}}
@php
    $nav = [['Tableau de bord', 'layout-dashboard', true], ['Docker', 'box', false], ['Services', 'server', false], ['Alertes', 'bell', false], ['Réglages', 'settings', false]];
    $stats = [['Température CPU', '52,3', '°C', 'ok'], ['CPU', '18', '%', 'ok'], ['Mémoire', '3,1', 'Go / 4', 'warn'], ['Disque /', '87', '%', 'crit'], ['Réseau ↓', '1,24', 'Mo/s', 'ok'], ['Charge 1 min', '0,42', '', 'ok']];
    $containers = [['ori-control-center', 'En marche', 'ok'], ['nginx-proxy', 'En marche', 'ok'], ['pihole', 'En marche', 'ok'], ['backup', 'Arrêté', 'crit']];
    $levels = ['ok' => 'bg-emerald-500', 'warn' => 'bg-amber-500', 'crit' => 'bg-red-500'];
    $badges = ['ok' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-400', 'warn' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400', 'crit' => 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-400'];
@endphp
<x-layouts.base title="V1 · Ardoise & émeraude">
    <div x-data="appShell" x-on:keydown.escape.window="closeDrawer()" class="flex min-h-dvh">
        {{-- Mobile overlay --}}
        <div x-show="drawer" x-cloak x-transition.opacity x-on:click="closeDrawer()" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

        {{-- Sidebar: drawer on mobile/tablet, collapsible on desktop --}}
        <aside x-bind:class="{ 'translate-x-0!': drawer, 'lg:w-16': collapsed, 'lg:w-64': !collapsed }"
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-all lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex h-16 items-center gap-2 px-4">
                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-emerald-600 text-white"><x-icon name="cpu" class="size-5" /></span>
                <span x-bind:class="collapsed && 'lg:hidden'" class="font-semibold">Ori Control</span>
                <button type="button" x-on:click="closeDrawer()" class="ml-auto lg:hidden" aria-label="Fermer le menu"><x-icon name="x" class="size-5" /></button>
            </div>
            <nav class="flex-1 space-y-1 px-2">
                @foreach ($nav as [$label, $icon, $active])
                    <a href="#" title="{{ $label }}" @class(['flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' => $active, 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' => ! $active])>
                        <x-icon :name="$icon" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
            <button type="button" x-on:click="toggleCollapsed()" class="m-2 hidden items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-100 lg:flex dark:hover:bg-slate-800">
                <x-icon name="panel-left" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">Réduire</span>
            </button>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Header: menu button, hostname, theme, logout --}}
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80">
                <button type="button" x-on:click="openDrawer()" class="lg:hidden" aria-label="Ouvrir le menu"><x-icon name="menu" class="size-6" /></button>
                <div class="min-w-0">
                    <p class="truncate font-semibold">ori-pi</p>
                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">Raspberry Pi 5 · en ligne depuis 12 j</p>
                </div>
                <x-theme-switcher class="ml-auto" />
                <button type="button" class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                    <x-icon name="log-out" class="size-5" /><span class="hidden sm:inline">Déconnexion</span>
                </button>
            </header>

            {{-- Content: dashboard mock --}}
            <main class="space-y-6 p-4 lg:p-8">
                <h1 class="text-2xl font-semibold">Tableau de bord</h1>

                {{-- Stat tiles --}}
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
                    @foreach ($stats as [$label, $value, $unit, $level])
                        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                            <p class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400"><span class="size-2 rounded-full {{ $levels[$level] }}"></span>{{ $label }}</p>
                            <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $value }} <span class="text-sm font-normal text-slate-500">{{ $unit }}</span></p>
                        </div>
                    @endforeach
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    {{-- Chart card --}}
                    <section class="rounded-xl border border-slate-200 bg-white p-4 lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-4 flex items-center justify-between"><h2 class="font-semibold">CPU — 24 h</h2><span class="text-sm text-slate-500">moy. 21 %</span></div>
                        <svg viewBox="0 0 300 80" class="h-40 w-full text-emerald-500" preserveAspectRatio="none"><polyline fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke" points="0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48" /></svg>
                    </section>

                    {{-- Containers card --}}
                    <section class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="mb-3 font-semibold">Conteneurs</h2>
                        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($containers as [$name, $state, $level])
                                <li class="flex items-center justify-between py-2 text-sm"><span class="truncate">{{ $name }}</span><span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $badges[$level] }}">{{ $state }}</span></li>
                            @endforeach
                        </ul>
                        <button type="button" class="mt-4 w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">Voir tout</button>
                    </section>
                </div>
            </main>
        </div>
    </div>
</x-layouts.base>
