{{-- Header: menu button (mobile), hostname, live status, theme switcher, power, logout --}}
<header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-emerald-500/20 bg-white/30 px-4 backdrop-blur-xl dark:bg-black/30">
    <button type="button" x-on:click="openDrawer()" class="lg:hidden" aria-label="Ouvrir le menu"><x-icon name="menu" class="size-6" /></button>

    {{-- Hostname --}}
    <p class="min-w-0 flex-1 truncate font-semibold" title="Hôte">{{ config('occ.hostname') }}</p>

    {{-- Live status (pages with real-time updates only; resources/js/components/liveStatus.js) --}}
    <p x-data="liveStatus" x-show="status" x-cloak role="status" x-bind:title="label" x-bind:data-status="status"
        class="group inline-flex items-center gap-2 rounded-full px-2.5 py-1 text-xs ring-1 ring-black/5 dark:ring-white/10">
        <span class="size-2 rounded-full bg-slate-400 group-data-[status=connecting]:bg-amber-500 group-data-[status=live]:animate-pulse group-data-[status=live]:bg-emerald-500 group-data-[status=live]:shadow-[0_0_8px] group-data-[status=live]:shadow-emerald-500"></span>
        <span class="hidden opacity-80 sm:inline" x-text="label"></span>
    </p>

    {{-- Theme --}}
    <x-theme-switcher class="bg-white/50! ring-1 ring-black/5 dark:bg-white/10! dark:ring-white/10" />

    {{-- Power: reboot / poweroff (resources/js/components/powerMenu.js) --}}
    <div x-data="powerMenu({{ Js::from(route('power', ['action' => '__action__'])) }})">
        <button type="button" x-on:click="show()" class="inline-flex items-center rounded-xl p-2 hover:bg-white/50 dark:hover:bg-white/10" aria-label="Redémarrer ou éteindre" title="Redémarrer ou éteindre">
            <x-icon name="power" class="size-5" />
        </button>

        {{-- Power dialog (teleported: the header is blurred) --}}
        <template x-teleport="body">
            <div x-show="open" x-cloak x-on:keydown.escape.window="cancel()" class="fixed inset-0 z-50 grid place-items-center p-4">
                <div x-show="open" x-transition.opacity x-on:click="cancel()" class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm"></div>
                <form x-show="open" x-transition x-on:submit.prevent="submit()" role="dialog" aria-modal="true" aria-labelledby="power-title"
                    class="relative w-full max-w-md space-y-4 rounded-2xl border border-emerald-500/20 bg-white/90 p-6 shadow-2xl backdrop-blur-xl dark:bg-slate-950/90">
                    <h2 id="power-title" class="text-lg font-semibold">Alimentation de {{ config('occ.hostname') }}</h2>

                    {{-- Done: the host is going down --}}
                    <p x-show="done" x-text="done" role="status" class="rounded-xl bg-amber-500/15 px-4 py-3 text-sm text-amber-800 dark:text-amber-200"></p>

                    <template x-if="!done">
                        <div class="space-y-4">
                            {{-- Action choice --}}
                            <fieldset class="grid grid-cols-2 gap-2 text-sm">
                                <legend class="sr-only">Action</legend>
                                <label class="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2 ring-1 ring-black/10 has-checked:bg-emerald-500/10 has-checked:ring-emerald-500 dark:ring-white/10">
                                    <input type="radio" value="reboot" x-model="action" class="accent-emerald-500"><x-icon name="rotate-cw" class="size-4" />Redémarrer
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2 ring-1 ring-black/10 has-checked:bg-rose-500/10 has-checked:ring-rose-500 dark:ring-white/10">
                                    <input type="radio" value="poweroff" x-model="action" class="accent-rose-500"><x-icon name="power" class="size-4" />Éteindre
                                </label>
                            </fieldset>

                            {{-- Consequence --}}
                            <p class="text-sm text-slate-600 dark:text-slate-300">
                                <span x-show="action === 'reboot'">OCC et tous les services de l'hôte seront indisponibles pendant une à deux minutes.</span>
                                <span x-show="action === 'poweroff'" x-cloak>Le Raspberry Pi s'arrête : il faudra le rallumer physiquement (alimentation).</span>
                            </p>

                            {{-- Second confirmation: mandatory box --}}
                            <label class="flex items-start gap-2 text-sm">
                                <input type="checkbox" x-model="confirmed" class="mt-0.5 accent-rose-500">
                                <span>Je confirme vouloir <b x-text="action === 'reboot' ? 'redémarrer' : 'éteindre'"></b> {{ config('occ.hostname') }}.</span>
                            </label>

                            <p x-show="error" x-text="error" role="alert" class="text-sm text-rose-600 dark:text-rose-400"></p>
                        </div>
                    </template>

                    {{-- Buttons --}}
                    <div class="flex justify-end gap-3 pt-2">
                        <x-button variant="ghost" x-on:click="cancel()" x-text="done ? 'Fermer' : 'Annuler'">Annuler</x-button>
                        <x-button type="submit" variant="danger" x-show="!done" x-bind:disabled="!confirmed || busy">
                            <span x-text="action === 'reboot' ? 'Redémarrer' : 'Éteindre'">Redémarrer</span>
                        </x-button>
                    </div>
                </form>
            </div>
        </template>
    </div>

    {{-- Logout --}}
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm hover:bg-white/50 dark:hover:bg-white/10">
            <x-icon name="log-out" class="size-5" /><span class="hidden sm:inline">Déconnexion</span>
        </button>
    </form>
</header>
