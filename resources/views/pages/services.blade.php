@php
    // Action buttons: label, icon, button variant.
    $actions = [
        'start' => ['Démarrer', 'play', 'secondary'],
        'restart' => ['Redémarrer', 'rotate-cw', 'secondary'],
        'stop' => ['Arrêter', 'square', 'danger'],
    ];
    $component = [
        'reachable' => $reachable,
        'units' => $units,
        'urls' => ['units' => route('services.units'), 'action' => route('services.action', ['unit' => '__unit__', 'action' => '__action__'])],
    ];
@endphp
<x-layouts.app title="Services">
    <div data-module="services" x-data="servicesList({{ Js::from($component) }})" class="space-y-4">
        {{-- Title + feedback of the last action --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-semibold">Services systemd</h1>
            <p x-show="message" x-cloak role="status" x-text="message" x-bind:class="failed ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-300'" class="text-sm"></p>
        </div>

        {{-- Agent unreachable --}}
        <p x-show="!reachable" @if ($reachable) x-cloak @endif class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-300">
            Agent hôte injoignable : états inconnus, actions indisponibles.
        </p>

        @if ($units === [])
            {{-- Empty whitelist --}}
            <x-card>
                <p class="text-sm text-slate-500 dark:text-slate-400">Aucun service configuré : renseigner <code class="font-mono">OCC_SYSTEMD_UNITS</code> dans <code class="font-mono">.env</code> (ex. <code class="font-mono">nginx,mysql</code>) puis redémarrer OCC.</p>
            </x-card>
        @else
            {{-- Unit cards: name, state badge, details, actions --}}
            <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                <template x-for="unit in units" x-bind:key="unit.unit">
                    <x-card class="group flex flex-col" x-bind:data-level="unit.level">
                        {{-- Unit header: state dot + name + description, state badge --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="flex items-center gap-2 font-semibold">
                                    <span class="size-2.5 shrink-0 rounded-full bg-slate-400 group-data-[level=ok]:bg-emerald-500 group-data-[level=ok]:shadow-[0_0_8px] group-data-[level=ok]:shadow-emerald-500 group-data-[level=warn]:animate-pulse group-data-[level=warn]:bg-amber-500 group-data-[level=crit]:bg-rose-500"></span>
                                    <span class="truncate font-mono" x-text="unit.unit"></span>
                                </h2>
                                <p class="mt-1 truncate text-sm text-slate-500 dark:text-slate-400" x-text="unit.description || ' '" x-bind:title="unit.description"></p>
                            </div>
                            <span class="inline-flex shrink-0 items-center rounded-full bg-slate-500/15 px-2 py-0.5 text-xs font-medium text-slate-700 group-data-[level=ok]:bg-emerald-500/15 group-data-[level=ok]:text-emerald-700 group-data-[level=warn]:bg-amber-500/15 group-data-[level=warn]:text-amber-700 group-data-[level=crit]:bg-rose-500/15 group-data-[level=crit]:text-rose-700 dark:text-slate-300 dark:group-data-[level=ok]:text-emerald-300 dark:group-data-[level=warn]:text-amber-300 dark:group-data-[level=crit]:text-rose-300"
                                x-text="unit.state" x-bind:title="unit.sub"></span>
                        </div>

                        {{-- Details: boot, uptime, memory --}}
                        <dl class="mt-4 grid grid-cols-3 gap-2 text-sm">
                            <div><dt class="text-xs opacity-70">Lancement</dt><dd class="font-medium" x-text="unit.enabled"></dd></div>
                            <div><dt class="text-xs opacity-70">Actif depuis</dt><dd class="font-medium tabular-nums" x-text="unit.since" x-bind:title="unit.sinceTitle"></dd></div>
                            <div><dt class="text-xs opacity-70">Mémoire</dt><dd class="font-medium tabular-nums" x-text="unit.memory"></dd></div>
                        </dl>

                        {{-- Actions (confirmation modal below) --}}
                        <div class="mt-auto flex flex-wrap gap-2 pt-4">
                            @foreach ($actions as $action => [$label, $icon, $variant])
                                <x-button :variant="$variant" class="px-3! py-1.5!" x-show="unit.can.{{ $action }}" x-bind:disabled="busy || !reachable" x-on:click="ask(unit.unit, '{{ $action }}')">
                                    <x-icon :name="$icon" class="size-4" />{{ $label }}
                                </x-button>
                            @endforeach
                        </div>
                    </x-card>
                </template>
            </div>
        @endif

        {{-- Confirmation modal (teleported: blurred ancestors would trap position:fixed) --}}
        <template x-teleport="body">
            <div x-show="pending" x-cloak x-on:keydown.escape.window="cancel()" class="fixed inset-0 z-50 grid place-items-center p-4">
                <div x-show="pending" x-transition.opacity x-on:click="cancel()" class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm"></div>
                <div x-show="pending" x-transition role="dialog" aria-modal="true" aria-labelledby="unit-action-title"
                    class="relative w-full max-w-md rounded-2xl border border-emerald-500/20 bg-white/90 p-6 shadow-2xl backdrop-blur-xl dark:bg-slate-950/90">
                    @foreach ($actions as $action => [$label, $icon, $variant])
                        <template x-if="pending?.action === '{{ $action }}'">
                            <div>
                                <h2 id="unit-action-title" class="text-lg font-semibold">{{ $label }} <span class="font-mono" x-text="pending.unit"></span> ?</h2>
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">L'action est transmise à systemd sur l'hôte ; son état se met à jour dans quelques secondes.</p>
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
