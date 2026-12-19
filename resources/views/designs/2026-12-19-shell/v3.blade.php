{{-- Violet flottant — sidebar détachée arrondie, jauges circulaires --}}
@php
    $nav = [['Tableau de bord', 'layout-dashboard', true], ['Docker', 'box', false], ['Services', 'server', false], ['Alertes', 'bell', false], ['Réglages', 'settings', false]];
    $gauges = [['Température CPU', '52,3 °C', 52, 'ok'], ['CPU', '18 %', 18, 'ok'], ['Mémoire', '78 %', 78, 'warn'], ['Disque /', '87 %', 87, 'crit']];
    $minis = [['Réseau ↓', '1,24 Mo/s'], ['Réseau ↑', '0,18 Mo/s'], ['Charge', '0,42 · 0,38 · 0,35'], ['Disponibilité', '12 j 4 h']];
    $containers = [['ori-control-center', 'En marche', 'ok'], ['nginx-proxy', 'En marche', 'ok'], ['pihole', 'En marche', 'ok'], ['backup', 'Arrêté', 'crit']];
    $stroke = ['ok' => 'text-violet-500', 'warn' => 'text-amber-500', 'crit' => 'text-red-500'];
    $badges = ['ok' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300', 'warn' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300', 'crit' => 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300'];
@endphp
<x-layouts.base title="V3 · Violet flottant" class="bg-zinc-100! text-zinc-900! dark:bg-zinc-950! dark:text-zinc-100!">
    <div x-data="appShell" x-on:keydown.escape.window="closeDrawer()" class="flex min-h-dvh lg:p-3">
        {{-- Mobile overlay --}}
        <div x-show="drawer" x-cloak x-transition.opacity x-on:click="closeDrawer()" class="fixed inset-0 z-30 bg-zinc-900/40 backdrop-blur-sm lg:hidden"></div>

        {{-- Sidebar: floating card --}}
        <aside x-bind:class="{ 'translate-x-0!': drawer, 'lg:w-20': collapsed, 'lg:w-64': !collapsed }"
            class="fixed inset-y-3 left-3 z-40 flex w-64 -translate-x-[110%] flex-col rounded-2xl bg-white p-3 shadow-xl shadow-zinc-900/5 transition-all lg:sticky lg:top-3 lg:h-[calc(100dvh-1.5rem)] lg:translate-x-0 dark:bg-zinc-900">
            <div class="mb-6 flex items-center gap-3 px-2 pt-1">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-500 text-white"><x-icon name="cpu" class="size-5" /></span>
                <span x-bind:class="collapsed && 'lg:hidden'" class="leading-tight"><span class="block font-semibold">Ori</span><span class="text-xs text-zinc-500">Control Center</span></span>
                <button type="button" x-on:click="closeDrawer()" class="ml-auto lg:hidden" aria-label="Fermer le menu"><x-icon name="x" class="size-5" /></button>
            </div>
            <nav class="flex-1 space-y-1">
                @foreach ($nav as [$label, $icon, $active])
                    <a href="#" title="{{ $label }}" @class(['flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition', 'bg-violet-600 text-white shadow-lg shadow-violet-600/30' => $active, 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800' => ! $active])>
                        <x-icon :name="$icon" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
            <button type="button" x-on:click="toggleCollapsed()" class="hidden items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-zinc-500 hover:bg-zinc-100 lg:flex dark:hover:bg-zinc-800">
                <x-icon name="panel-left" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">Réduire</span>
            </button>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col lg:pl-3">
            {{-- Header: greeting/hostname, theme, logout --}}
            <header class="flex items-center gap-3 px-4 py-4 lg:px-2">
                <button type="button" x-on:click="openDrawer()" class="rounded-xl bg-white p-2 shadow-sm lg:hidden dark:bg-zinc-900" aria-label="Ouvrir le menu"><x-icon name="menu" class="size-5" /></button>
                <div class="min-w-0">
                    <p class="text-xs text-zinc-500">Bonjour 👋</p>
                    <p class="truncate text-lg font-semibold">ori-pi</p>
                </div>
                <x-theme-switcher class="ml-auto bg-white! shadow-sm dark:bg-zinc-900!" />
                <button type="button" class="rounded-xl bg-white p-2.5 text-zinc-600 shadow-sm hover:text-violet-600 dark:bg-zinc-900 dark:text-zinc-300" title="Déconnexion" aria-label="Déconnexion"><x-icon name="log-out" class="size-5" /></button>
            </header>

            {{-- Content: dashboard mock --}}
            <main class="space-y-4 px-4 pb-6 lg:px-2">
                {{-- Gauges --}}
                <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
                    @foreach ($gauges as [$label, $value, $pct, $level])
                        <div class="flex flex-col items-center gap-3 rounded-2xl bg-white p-5 shadow-sm sm:flex-row dark:bg-zinc-900">
                            <svg viewBox="0 0 36 36" class="size-16 shrink-0 -rotate-90 {{ $stroke[$level] }}"><circle cx="18" cy="18" r="15.9" fill="none" class="stroke-zinc-200 dark:stroke-zinc-800" stroke-width="3.5" /><circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="{{ $pct }} 100" /></svg>
                            <div class="text-center sm:text-left"><p class="text-sm text-zinc-500">{{ $label }}</p><p class="text-xl font-semibold tabular-nums">{{ $value }}</p></div>
                        </div>
                    @endforeach
                </div>

                {{-- Secondary values --}}
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    @foreach ($minis as [$label, $value])
                        <div class="rounded-2xl bg-white px-4 py-3 shadow-sm dark:bg-zinc-900"><p class="text-xs text-zinc-500">{{ $label }}</p><p class="font-semibold tabular-nums">{{ $value }}</p></div>
                    @endforeach
                </div>

                <div class="grid gap-4 lg:grid-cols-5">
                    {{-- Chart card --}}
                    <section class="rounded-2xl bg-white p-5 shadow-sm lg:col-span-3 dark:bg-zinc-900">
                        <h2 class="mb-4 font-semibold">Activité CPU</h2>
                        <svg viewBox="0 0 300 80" class="h-44 w-full" preserveAspectRatio="none"><defs><linearGradient id="v3g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8b5cf6" stop-opacity=".35" /><stop offset="1" stop-color="#8b5cf6" stop-opacity="0" /></linearGradient></defs><path fill="url(#v3g)" d="M0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48 V80 H0Z" /><polyline fill="none" stroke="#8b5cf6" stroke-width="2.5" vector-effect="non-scaling-stroke" points="0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48" /></svg>
                    </section>

                    {{-- Containers card --}}
                    <section class="rounded-2xl bg-white p-5 shadow-sm lg:col-span-2 dark:bg-zinc-900">
                        <h2 class="mb-3 font-semibold">Conteneurs</h2>
                        <ul class="space-y-2">
                            @foreach ($containers as [$name, $state, $level])
                                <li class="flex items-center justify-between gap-2 rounded-xl bg-zinc-50 px-3 py-2 text-sm dark:bg-zinc-800/60"><span class="truncate">{{ $name }}</span><span class="rounded-lg px-2 py-0.5 text-xs font-medium {{ $badges[$level] }}">{{ $state }}</span></li>
                            @endforeach
                        </ul>
                        <button type="button" class="mt-4 w-full rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-medium text-white shadow-lg shadow-violet-600/30 hover:bg-violet-700">Voir les conteneurs</button>
                    </section>
                </div>
            </main>
        </div>
    </div>
</x-layouts.base>
