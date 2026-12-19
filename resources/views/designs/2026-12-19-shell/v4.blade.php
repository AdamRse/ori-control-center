{{-- Terminal ambre — dense, monospace, bordures fines, tableau compact --}}
@php
    $nav = [['Tableau de bord', 'layout-dashboard', true, 'F1'], ['Docker', 'box', false, 'F2'], ['Services', 'server', false, 'F3'], ['Alertes', 'bell', false, 'F4'], ['Réglages', 'settings', false, 'F5']];
    $stats = [['temp_cpu', '52.3', '°C', 'ok', 52], ['cpu', '18.0', '%', 'ok', 18], ['mem', '3.1/4.0', 'Go', 'warn', 78], ['disk /', '87', '%', 'crit', 87], ['net rx', '1.24', 'Mo/s', 'ok', 30], ['load', '0.42', '1m', 'ok', 10]];
    $containers = [['ori-control-center', 'running', '2.1 %', '142 Mo', 'ok'], ['nginx-proxy', 'running', '0.3 %', '18 Mo', 'ok'], ['pihole', 'running', '1.2 %', '96 Mo', 'ok'], ['backup', 'exited', '—', '—', 'crit']];
    $text = ['ok' => 'text-emerald-600 dark:text-emerald-400', 'warn' => 'text-amber-600 dark:text-amber-400', 'crit' => 'text-red-600 dark:text-red-400'];
    $bar = ['ok' => 'bg-emerald-500', 'warn' => 'bg-amber-500', 'crit' => 'bg-red-500'];
@endphp
<x-layouts.base title="V4 · Terminal ambre" class="bg-stone-50! font-mono! text-stone-800! dark:bg-neutral-950! dark:text-neutral-200!">
    <div x-data="appShell" x-on:keydown.escape.window="closeDrawer()" class="flex min-h-dvh text-sm">
        {{-- Mobile overlay --}}
        <div x-show="drawer" x-cloak x-on:click="closeDrawer()" class="fixed inset-0 z-30 bg-black/50 lg:hidden"></div>

        {{-- Sidebar: compact list with shortcuts --}}
        <aside x-bind:class="{ 'translate-x-0!': drawer, 'lg:w-14': collapsed, 'lg:w-56': !collapsed }"
            class="fixed inset-y-0 left-0 z-40 flex w-56 -translate-x-full flex-col border-r border-stone-300 bg-stone-100 transition-all lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0 dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex h-11 items-center gap-2 border-b border-stone-300 px-4 dark:border-neutral-800">
                <span class="text-amber-600 dark:text-amber-400">▍</span>
                <span x-bind:class="collapsed && 'lg:hidden'" class="font-bold">occ</span>
                <button type="button" x-on:click="closeDrawer()" class="ml-auto lg:hidden" aria-label="Fermer le menu"><x-icon name="x" class="size-4" /></button>
            </div>
            <nav class="flex-1 py-2">
                @foreach ($nav as [$label, $icon, $active, $key])
                    <a href="#" title="{{ $label }}" @class(['flex items-center gap-3 px-4 py-1.5', 'bg-amber-400 text-neutral-950' => $active, 'hover:bg-stone-200 dark:hover:bg-neutral-800' => ! $active])>
                        <x-icon :name="$icon" class="size-4" /><span x-bind:class="collapsed && 'lg:hidden'" class="flex-1 whitespace-nowrap">{{ $label }}</span><span x-bind:class="collapsed && 'lg:hidden'" class="text-xs opacity-50">{{ $key }}</span>
                    </a>
                @endforeach
            </nav>
            <button type="button" x-on:click="toggleCollapsed()" class="hidden items-center gap-3 border-t border-stone-300 px-4 py-2 hover:bg-stone-200 lg:flex dark:border-neutral-800 dark:hover:bg-neutral-800">
                <x-icon name="panel-left" class="size-4" /><span x-bind:class="collapsed && 'lg:hidden'">réduire</span>
            </button>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Header: prompt-like hostname, theme, logout --}}
            <header class="sticky top-0 z-20 flex h-11 items-center gap-3 border-b border-stone-300 bg-stone-50 px-4 dark:border-neutral-800 dark:bg-neutral-950">
                <button type="button" x-on:click="openDrawer()" class="lg:hidden" aria-label="Ouvrir le menu"><x-icon name="menu" class="size-5" /></button>
                <span class="truncate"><span class="text-amber-600 dark:text-amber-400">admin@ori-pi</span>:<span class="text-sky-700 dark:text-sky-400">~/tableau-de-bord</span>$</span>
                <x-theme-switcher class="ml-auto rounded-none! bg-transparent! p-0!" />
                <button type="button" class="border border-stone-300 px-2 py-0.5 hover:border-amber-500 hover:text-amber-600 dark:border-neutral-700 dark:hover:text-amber-400">exit</button>
            </header>

            {{-- Content: dashboard mock --}}
            <main class="space-y-4 p-4">
                {{-- Stat grid --}}
                <div class="grid grid-cols-2 border-t border-l border-stone-300 md:grid-cols-3 xl:grid-cols-6 dark:border-neutral-800">
                    @foreach ($stats as [$label, $value, $unit, $level, $pct])
                        <div class="border-r border-b border-stone-300 p-3 dark:border-neutral-800">
                            <p class="text-xs text-stone-500 dark:text-neutral-500">{{ $label }}</p>
                            <p class="text-xl font-bold tabular-nums {{ $text[$level] }}">{{ $value }} <span class="text-xs font-normal text-stone-500">{{ $unit }}</span></p>
                            <div class="mt-2 h-1 bg-stone-200 dark:bg-neutral-800"><div class="h-1 {{ $bar[$level] }}" style="width: {{ $pct }}%"></div></div>
                        </div>
                    @endforeach
                </div>

                {{-- Chart --}}
                <section class="border border-stone-300 p-3 dark:border-neutral-800">
                    <p class="mb-2 text-xs text-stone-500"># cpu_usage — 24h — step 5m</p>
                    <svg viewBox="0 0 300 80" class="h-36 w-full text-amber-500" preserveAspectRatio="none"><polyline fill="none" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke" points="0,60 20,55 40,58 60,40 80,45 100,30 120,42 140,38 160,50 180,35 200,20 220,32 240,28 260,45 280,40 300,48" /></svg>
                </section>

                {{-- Containers table --}}
                <section class="overflow-x-auto border border-stone-300 dark:border-neutral-800">
                    <table class="w-full text-left">
                        <thead class="bg-stone-100 text-xs text-stone-500 dark:bg-neutral-900"><tr><th class="px-3 py-1.5">NOM</th><th class="px-3 py-1.5">ÉTAT</th><th class="px-3 py-1.5 text-right">CPU</th><th class="px-3 py-1.5 text-right">RAM</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($containers as [$name, $state, $cpu, $ram, $level])
                                <tr class="border-t border-stone-200 dark:border-neutral-800"><td class="px-3 py-1.5">{{ $name }}</td><td class="px-3 py-1.5 {{ $text[$level] }}">{{ $state }}</td><td class="px-3 py-1.5 text-right tabular-nums">{{ $cpu }}</td><td class="px-3 py-1.5 text-right tabular-nums">{{ $ram }}</td><td class="px-3 py-1.5 text-right"><button type="button" class="text-xs text-amber-600 hover:underline dark:text-amber-400">[restart]</button></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            </main>
        </div>
    </div>
</x-layouts.base>
