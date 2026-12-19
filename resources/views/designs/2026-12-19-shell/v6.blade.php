{{-- Verre indigo — fond dégradé, panneaux translucides, carte « santé » mise en avant --}}
@php
    $nav = [['Tableau de bord', 'layout-dashboard', true], ['Docker', 'box', false], ['Services', 'server', false], ['Alertes', 'bell', false], ['Réglages', 'settings', false]];
    $stats = [['CPU', '18', '%', 'ok', 18], ['Mémoire', '78', '%', 'warn', 78], ['Disque /', '87', '%', 'crit', 87], ['Réseau ↓', '1,24', 'Mo/s', 'ok', 30]];
    $containers = [['ori-control-center', 'En marche', 'ok'], ['nginx-proxy', 'En marche', 'ok'], ['pihole', 'En marche', 'ok'], ['backup', 'Arrêté', 'crit']];
    $bar = ['ok' => 'bg-indigo-500', 'warn' => 'bg-amber-500', 'crit' => 'bg-rose-500'];
    $dot = ['ok' => 'bg-emerald-400', 'warn' => 'bg-amber-400', 'crit' => 'bg-rose-500'];
    $glass = 'rounded-2xl border border-white/60 bg-white/60 shadow-lg shadow-indigo-900/5 backdrop-blur-xl dark:border-white/10 dark:bg-white/5';
@endphp
<x-layouts.base title="V6 · Verre indigo" class="bg-gradient-to-br! from-indigo-100 via-slate-50 to-sky-100 dark:from-slate-950 dark:via-indigo-950 dark:to-slate-950">
    <div x-data="appShell" x-on:keydown.escape.window="closeDrawer()" class="flex min-h-dvh gap-4 lg:p-4">
        {{-- Mobile overlay --}}
        <div x-show="drawer" x-cloak x-transition.opacity x-on:click="closeDrawer()" class="fixed inset-0 z-30 bg-slate-900/30 backdrop-blur-sm lg:hidden"></div>

        {{-- Sidebar: translucent panel --}}
        <aside x-bind:class="{ 'translate-x-0!': drawer, 'lg:w-[4.5rem]': collapsed, 'lg:w-60': !collapsed }"
            class="{{ $glass }} fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col rounded-l-none p-3 transition-all max-lg:bg-white/90 max-lg:dark:bg-slate-900/90 lg:sticky lg:top-4 lg:h-[calc(100dvh-2rem)] lg:translate-x-0 lg:rounded-l-2xl">
            <div class="mb-6 flex items-center gap-2 px-2 pt-1">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/40"><x-icon name="cpu" class="size-5" /></span>
                <span x-bind:class="collapsed && 'lg:hidden'" class="font-semibold">Ori Control</span>
                <button type="button" x-on:click="closeDrawer()" class="ml-auto lg:hidden" aria-label="Fermer le menu"><x-icon name="x" class="size-5" /></button>
            </div>
            <nav class="flex-1 space-y-1">
                @foreach ($nav as [$label, $icon, $active])
                    <a href="#" title="{{ $label }}" @class(['flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium', 'bg-white text-indigo-700 shadow-sm dark:bg-white/10 dark:text-white' => $active, 'text-slate-600 hover:bg-white/60 dark:text-slate-300 dark:hover:bg-white/5' => ! $active])>
                        <x-icon :name="$icon" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
            <button type="button" x-on:click="toggleCollapsed()" class="hidden items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-500 hover:bg-white/60 lg:flex dark:text-slate-400 dark:hover:bg-white/5">
                <x-icon name="panel-left" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">Réduire</span>
            </button>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col gap-4 p-4 lg:p-0">
            {{-- Header: hostname, theme, logout --}}
            <header class="{{ $glass }} flex items-center gap-3 px-4 py-3">
                <button type="button" x-on:click="openDrawer()" class="lg:hidden" aria-label="Ouvrir le menu"><x-icon name="menu" class="size-6" /></button>
                <p class="truncate font-semibold">ori-pi <span class="font-normal text-slate-500 dark:text-slate-400">· Raspberry Pi 5</span></p>
                <x-theme-switcher class="ml-auto bg-white/70! dark:bg-white/10!" />
                <button type="button" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3 py-2 text-sm font-medium text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-700"><x-icon name="log-out" class="size-4" /><span class="hidden sm:inline">Déconnexion</span></button>
            </header>

            {{-- Content: dashboard mock --}}
            <main class="grid gap-4 lg:grid-cols-3">
                {{-- Health hero --}}
                <section class="{{ $glass }} flex flex-col justify-between gap-4 p-6">
                    <div class="flex items-center justify-between"><h2 class="font-semibold">Santé du Pi</h2><span class="rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">Aucun bridage</span></div>
                    <p class="text-6xl font-light tabular-nums">52,3<span class="text-2xl text-slate-500">°C</span></p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Charge 0,42 · 0,38 · 0,35 — en ligne depuis 12&nbsp;j&nbsp;4&nbsp;h</p>
                </section>

                {{-- Stat bars --}}
                <section class="{{ $glass }} grid grid-cols-2 gap-5 p-6 lg:col-span-2">
                    @foreach ($stats as [$label, $value, $unit, $level, $pct])
                        <div>
                            <p class="flex justify-between text-sm"><span class="text-slate-500 dark:text-slate-400">{{ $label }}</span><span class="font-semibold tabular-nums">{{ $value }} {{ $unit }}</span></p>
                            <div class="mt-2 h-2 rounded-full bg-slate-200/70 dark:bg-white/10"><div class="h-2 rounded-full {{ $bar[$level] }}" style="width: {{ $pct }}%"></div></div>
                        </div>
                    @endforeach
                </section>

                {{-- Chart card --}}
                <section class="{{ $glass }} p-6 lg:col-span-2">
                    <h2 class="mb-4 font-semibold">CPU — 24 h</h2>
                    <svg viewBox="0 0 300 80" class="h-44 w-full text-indigo-500" preserveAspectRatio="none"><path fill="currentColor" fill-opacity=".15" d="M0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48 V80 H0Z" /><polyline fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke" points="0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48" /></svg>
                </section>

                {{-- Containers card --}}
                <section class="{{ $glass }} p-6">
                    <h2 class="mb-3 font-semibold">Conteneurs</h2>
                    <ul class="space-y-2 text-sm">
                        @foreach ($containers as [$name, $state, $level])
                            <li class="flex items-center gap-2"><span class="size-2 rounded-full {{ $dot[$level] }}"></span><span class="flex-1 truncate">{{ $name }}</span><span class="text-slate-500 dark:text-slate-400">{{ $state }}</span></li>
                        @endforeach
                    </ul>
                </section>
            </main>
        </div>
    </div>
</x-layouts.base>
