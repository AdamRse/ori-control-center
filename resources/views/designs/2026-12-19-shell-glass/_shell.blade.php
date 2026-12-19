{{-- Shared shell of this proposal (V1 layout + circular gauges + glass + gradient). Each vN passes its theme in $t. --}}
@php
    $nav = [['Tableau de bord', 'layout-dashboard', true], ['Docker', 'box', false], ['Services', 'server', false], ['Alertes', 'bell', false], ['Réglages', 'settings', false]];
    $gauges = [['Température CPU', '52,3', '°C', 62, 'ok'], ['CPU', '18', '%', 18, 'ok'], ['Mémoire', '3,1', 'Go / 4', 78, 'warn'], ['Disque /', '87', '%', 87, 'crit'], ['Réseau ↓', '1,24', 'Mo/s', 10, 'ok'], ['Charge 1 min', '0,42', '/ 4', 10, 'ok']];
    $containers = [['ori-control-center', 'En marche', 'ok'], ['nginx-proxy', 'En marche', 'ok'], ['pihole', 'En marche', 'ok'], ['backup', 'Arrêté', 'crit']];
    $stroke = ['ok' => $t['okStroke'], 'warn' => 'text-amber-500', 'crit' => 'text-rose-500'];
    $gradients = ['ok' => $t['okGradient'], 'warn' => ['#fbbf24', '#f97316'], 'crit' => ['#fb7185', '#e11d48']];
    $badges = ['ok' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300', 'warn' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300', 'crit' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300'];
    $style = $t['gauge'];
    $gradient = $t['gradient'] ?? false;
    $glow = ($t['glow'] ?? false) ? 'drop-shadow-[0_0_6px_currentColor]' : '';
    $width = ['ring' => 3.5, 'arc' => 3, 'thin' => 1.8, 'side' => 3.5][$style];
    $points = '0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48';
@endphp
<x-layouts.base :title="$t['title']">
    {{-- Shared SVG gradients for gauges --}}
    <svg class="absolute size-0" aria-hidden="true"><defs>
        @foreach ($gradients as $level => [$from, $to])
            <linearGradient id="g-{{ $level }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{{ $from }}" /><stop offset="1" stop-color="{{ $to }}" /></linearGradient>
        @endforeach
    </defs></svg>

    {{-- Background: fixed gradient + optional blurred blobs --}}
    <div class="fixed inset-0 -z-10 overflow-hidden {{ $t['bg'] }}">
        @foreach ($t['blobs'] ?? [] as $blob)
            <div class="absolute rounded-full blur-3xl {{ $blob }}"></div>
        @endforeach
    </div>

    <div x-data="appShell" x-on:keydown.escape.window="closeDrawer()" class="flex min-h-dvh {{ $t['frame'] ?? '' }}">
        {{-- Mobile overlay --}}
        <div x-show="drawer" x-cloak x-transition.opacity x-on:click="closeDrawer()" class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-sm lg:hidden"></div>

        {{-- Sidebar: drawer on mobile/tablet, collapsible on desktop --}}
        <aside x-bind:class="{ 'translate-x-0!': drawer, 'lg:w-[4.5rem]': collapsed, 'lg:w-64': !collapsed }"
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col backdrop-blur-xl transition-all lg:sticky lg:translate-x-0 {{ $t['sidebar'] }}">
            <div class="flex h-16 items-center gap-2 px-4">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl text-white {{ $t['logo'] }}"><x-icon name="cpu" class="size-5" /></span>
                <span x-bind:class="collapsed && 'lg:hidden'" class="font-semibold whitespace-nowrap">Ori Control</span>
                <button type="button" x-on:click="closeDrawer()" class="ml-auto lg:hidden" aria-label="Fermer le menu"><x-icon name="x" class="size-5" /></button>
            </div>
            <nav class="flex-1 space-y-1 px-3">
                @foreach ($nav as [$label, $icon, $active])
                    <a href="#" title="{{ $label }}" @class(['flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium whitespace-nowrap transition', $t['navActive'] => $active, $t['nav'] => ! $active])>
                        <x-icon :name="$icon" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
            <button type="button" x-on:click="toggleCollapsed()" class="m-3 hidden items-center gap-3 rounded-xl px-3 py-2 text-sm lg:flex {{ $t['nav'] }}">
                <x-icon name="panel-left" class="size-5" /><span x-bind:class="collapsed && 'lg:hidden'">Réduire</span>
            </button>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col {{ $t['main'] ?? '' }}">
            {{-- Header: menu button, hostname, theme, logout --}}
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 px-4 backdrop-blur-xl {{ $t['header'] }}">
                <button type="button" x-on:click="openDrawer()" class="lg:hidden" aria-label="Ouvrir le menu"><x-icon name="menu" class="size-6" /></button>
                <div class="min-w-0">
                    <p class="truncate font-semibold">ori-pi</p>
                    <p class="truncate text-xs opacity-70">Raspberry Pi 5 · en ligne depuis 12&nbsp;j</p>
                </div>
                <x-theme-switcher class="ml-auto bg-white/50! ring-1 ring-black/5 dark:bg-white/10! dark:ring-white/10" />
                <button type="button" class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm hover:bg-white/50 dark:hover:bg-white/10">
                    <x-icon name="log-out" class="size-5" /><span class="hidden sm:inline">Déconnexion</span>
                </button>
            </header>

            {{-- Content: dashboard mock --}}
            <main class="space-y-6 p-4 lg:p-8">
                <h1 class="text-2xl font-semibold">Tableau de bord</h1>

                {{-- Circular gauges --}}
                <div @class(['grid gap-4', 'grid-cols-2 md:grid-cols-3 xl:grid-cols-6' => $style !== 'side', 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3' => $style === 'side'])>
                    @foreach ($gauges as [$label, $value, $unit, $pct, $level])
                        @php($paint = $gradient ? "url(#g-{$level})" : 'currentColor')
                        <div @class(['rounded-2xl p-4', $t['glass'], 'flex items-center gap-3' => $style === 'side', 'flex flex-col items-center text-center' => $style !== 'side'])>
                            @if ($style === 'side')
                                <svg viewBox="0 0 36 36" class="size-14 shrink-0 -rotate-90 {{ $stroke[$level] }}"><circle cx="18" cy="18" r="15.9155" fill="none" class="stroke-slate-900/10 dark:stroke-white/10" stroke-width="{{ $width }}" /><circle cx="18" cy="18" r="15.9155" fill="none" stroke="{{ $paint }}" stroke-width="{{ $width }}" stroke-linecap="round" stroke-dasharray="{{ $pct }} 100" /></svg>
                                <div class="min-w-0"><p class="truncate text-xs opacity-70">{{ $label }}</p><p class="text-xl font-semibold tabular-nums">{{ $value }} <span class="text-xs font-normal opacity-60">{{ $unit }}</span></p></div>
                            @else
                                <div class="relative size-24">
                                    @if ($style === 'arc')
                                        <svg viewBox="0 0 36 36" class="size-full rotate-135 {{ $stroke[$level] }}"><circle cx="18" cy="18" r="15.9155" fill="none" class="stroke-slate-900/10 dark:stroke-white/10" stroke-width="{{ $width }}" stroke-linecap="round" stroke-dasharray="75 100" /><circle cx="18" cy="18" r="15.9155" fill="none" stroke="{{ $paint }}" stroke-width="{{ $width }}" stroke-linecap="round" stroke-dasharray="{{ $pct * 0.75 }} 100" /></svg>
                                    @else
                                        <svg viewBox="0 0 36 36" class="size-full -rotate-90 {{ $stroke[$level] }} {{ $glow }}"><circle cx="18" cy="18" r="15.9155" fill="none" class="stroke-slate-900/10 dark:stroke-white/10" stroke-width="{{ $width }}" /><circle cx="18" cy="18" r="15.9155" fill="none" stroke="{{ $paint }}" stroke-width="{{ $width }}" stroke-linecap="round" stroke-dasharray="{{ $pct }} 100" /></svg>
                                    @endif
                                    <p class="absolute inset-0 grid place-content-center leading-tight"><span class="text-xl font-semibold tabular-nums">{{ $value }}</span><span class="text-xs opacity-60">{{ $unit }}</span></p>
                                </div>
                                <p class="mt-2 text-sm opacity-75">{{ $label }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    {{-- Chart card --}}
                    <section class="rounded-2xl p-5 lg:col-span-2 {{ $t['glass'] }}">
                        <div class="mb-4 flex items-center justify-between"><h2 class="font-semibold">CPU — 24 h</h2><span class="text-sm opacity-70">moy. 21 %</span></div>
                        <svg viewBox="0 0 300 80" class="h-40 w-full" preserveAspectRatio="none"><defs><linearGradient id="area" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{{ $t['chart'] }}" stop-opacity=".4" /><stop offset="1" stop-color="{{ $t['chart'] }}" stop-opacity="0" /></linearGradient></defs><path fill="url(#area)" d="M{{ $points }} V80 H0Z" /><polyline fill="none" stroke="{{ $t['chart'] }}" stroke-width="2.5" stroke-linejoin="round" vector-effect="non-scaling-stroke" points="{{ $points }}" /></svg>
                    </section>

                    {{-- Containers card --}}
                    <section class="rounded-2xl p-5 {{ $t['glass'] }}">
                        <h2 class="mb-3 font-semibold">Conteneurs</h2>
                        <ul class="space-y-2">
                            @foreach ($containers as [$name, $state, $level])
                                <li class="flex items-center justify-between gap-2 rounded-xl bg-white/40 px-3 py-2 text-sm dark:bg-white/5"><span class="truncate">{{ $name }}</span><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badges[$level] }}">{{ $state }}</span></li>
                            @endforeach
                        </ul>
                        <button type="button" class="mt-4 w-full rounded-xl px-4 py-2 text-sm font-medium text-white {{ $t['button'] }}">Voir tout</button>
                    </section>
                </div>
            </main>
        </div>
    </div>
</x-layouts.base>
