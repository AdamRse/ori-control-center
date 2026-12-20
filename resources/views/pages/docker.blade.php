@php
    // Action buttons: label, icon, button variant.
    $actions = [
        'start' => ['Démarrer', 'play', 'secondary'],
        'restart' => ['Redémarrer', 'rotate-cw', 'secondary'],
        'stop' => ['Arrêter', 'square', 'danger'],
    ];
    $component = [
        'reachable' => $reachable,
        'containers' => $containers,
        'urls' => ['containers' => route('docker.containers'), 'action' => route('docker.action', ['container' => '__id__', 'action' => '__action__'])],
    ];
    // Row columns (md+): name/image, state, since, CPU, RAM, actions. Below md: 2-column stacked card.
    $columns = 'md:grid-cols-[minmax(0,1fr)_9rem_6rem_5rem_9rem_minmax(0,16rem)]';
@endphp
<x-layouts.app title="Docker">
    <div data-module="docker" x-data="dockerList({{ Js::from($component) }})" class="space-y-4">
        {{-- Title + counters + feedback of the last action --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-baseline gap-x-3">
                <h1 class="text-xl font-semibold">Conteneurs Docker</h1>
                <p x-show="reachable" class="text-sm text-slate-500 dark:text-slate-400" x-text="summary"></p>
            </div>
            <p x-show="message" x-cloak role="status" x-text="message" x-bind:class="failed ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-300'" class="text-sm"></p>
        </div>

        {{-- Proxy unreachable --}}
        <p x-show="!reachable" @if ($reachable) x-cloak @endif class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-300">
            docker-proxy injoignable : conteneurs inconnus, actions indisponibles.
        </p>

        {{-- Container list --}}
        <x-card class="p-0!" x-show="reachable" :x-cloak="! $reachable">
            {{-- Column headers (md+) --}}
            <div class="hidden gap-4 border-b border-emerald-500/15 px-5 py-3 text-xs font-medium uppercase tracking-wide opacity-70 md:grid {{ $columns }}">
                <span>Conteneur</span><span>État</span><span>Depuis</span><span>CPU</span><span>Mémoire</span><span class="text-right">Actions</span>
            </div>

            {{-- No container --}}
            <p x-show="containers.length === 0" @if ($containers !== []) x-cloak @endif class="px-5 py-4 text-sm text-slate-500 dark:text-slate-400">Aucun conteneur sur l'hôte.</p>

            {{-- Rows: one per container (OCC's own last, without actions) --}}
            <ul class="divide-y divide-emerald-500/10">
                <template x-for="c in containers" x-bind:key="c.id">
                    <li class="group grid grid-cols-2 items-center gap-x-4 gap-y-2 px-5 py-3 {{ $columns }}" x-bind:data-level="c.level">
                        {{-- Name + image (+ OCC badge) --}}
                        <div class="col-span-2 min-w-0 md:col-span-1">
                            <p class="flex items-center gap-2 font-medium">
                                <span class="size-2.5 shrink-0 rounded-full bg-slate-400 group-data-[level=ok]:bg-emerald-500 group-data-[level=ok]:shadow-[0_0_8px] group-data-[level=ok]:shadow-emerald-500 group-data-[level=warn]:animate-pulse group-data-[level=warn]:bg-amber-500 group-data-[level=crit]:bg-rose-500"></span>
                                <span class="truncate font-mono text-sm" x-text="c.name" x-bind:title="c.name"></span>
                                <x-badge level="ok" x-show="c.protected" title="Conteneur d'OCC : pas d'action depuis OCC">OCC</x-badge>
                            </p>
                            <p class="mt-0.5 truncate pl-4.5 text-xs text-slate-500 dark:text-slate-400" x-text="c.image" x-bind:title="c.image"></p>
                        </div>

                        {{-- State badge (raw Docker status on hover) --}}
                        <div>
                            <span class="inline-flex items-center rounded-full bg-slate-500/15 px-2 py-0.5 text-xs font-medium text-slate-700 group-data-[level=ok]:bg-emerald-500/15 group-data-[level=ok]:text-emerald-700 group-data-[level=warn]:bg-amber-500/15 group-data-[level=warn]:text-amber-700 group-data-[level=crit]:bg-rose-500/15 group-data-[level=crit]:text-rose-700 dark:text-slate-300 dark:group-data-[level=ok]:text-emerald-300 dark:group-data-[level=warn]:text-amber-300 dark:group-data-[level=crit]:text-rose-300"
                                x-text="c.state" x-bind:title="c.status"></span>
                        </div>

                        {{-- Since (uptime, or time since it stopped) --}}
                        <p class="text-sm tabular-nums"><span class="text-xs opacity-70 md:hidden">Depuis </span><span x-text="c.since"></span></p>

                        {{-- CPU (% of the host) --}}
                        <p class="text-sm tabular-nums"><span class="text-xs opacity-70 md:hidden">CPU </span><span x-text="usage(c, 'cpu')" title="Part du processeur de l'hôte"></span></p>

                        {{-- Memory / limit --}}
                        <p class="text-sm tabular-nums"><span class="text-xs opacity-70 md:hidden">Mémoire </span><span x-text="usage(c, 'memory')"></span><span x-show="c.memory && c.memoryLimit" class="text-xs opacity-60" x-text="' / ' + c.memoryLimit"></span></p>

                        {{-- Actions (confirmation modal below) --}}
                        <div class="col-span-2 flex flex-wrap gap-2 md:col-span-1 md:justify-end">
                            @foreach ($actions as $action => [$label, $icon, $variant])
                                <x-button :variant="$variant" class="px-2.5! py-1! text-xs!" x-show="c.can.{{ $action }}" x-bind:disabled="busy" x-on:click="ask(c, '{{ $action }}')">
                                    <x-icon :name="$icon" class="size-3.5" />{{ $label }}
                                </x-button>
                            @endforeach
                        </div>
                    </li>
                </template>
            </ul>
        </x-card>

        {{-- Confirmation modal (teleported: blurred ancestors would trap position:fixed) --}}
        <template x-teleport="body">
            <div x-show="pending" x-cloak x-on:keydown.escape.window="cancel()" class="fixed inset-0 z-50 grid place-items-center p-4">
                <div x-show="pending" x-transition.opacity x-on:click="cancel()" class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm"></div>
                <div x-show="pending" x-transition role="dialog" aria-modal="true" aria-labelledby="container-action-title"
                    class="relative w-full max-w-md rounded-2xl border border-emerald-500/20 bg-white/90 p-6 shadow-2xl backdrop-blur-xl dark:bg-slate-950/90">
                    @foreach ($actions as $action => [$label, $icon, $variant])
                        <template x-if="pending?.action === '{{ $action }}'">
                            <div>
                                <h2 id="container-action-title" class="text-lg font-semibold">{{ $label }} <span class="font-mono" x-text="pending.name"></span> ?</h2>
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                                    @if ($action === 'start')
                                        Le conteneur démarre avec sa configuration actuelle.
                                    @else
                                        Le processus reçoit un arrêt propre (SIGTERM, 10 s maximum avant arrêt forcé).
                                    @endif
                                </p>
                                <div class="mt-6 flex justify-end gap-3">
                                    <x-button variant="ghost" x-init="$nextTick(() => $el.focus())" x-on:click="cancel()">Annuler</x-button>
                                    <x-button :variant="$action === 'stop' ? 'danger' : 'primary'" x-on:click="confirm()">{{ $label }}</x-button>
                                </div>
                            </div>
                        </template>
                    @endforeach
                </div>
            </div>
        </template>
    </div>
</x-layouts.app>
