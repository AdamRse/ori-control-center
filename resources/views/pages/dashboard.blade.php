<x-layouts.app title="Tableau de bord">
    {{-- Current values (placeholders until metrics collection, STEP-05/06) --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ([['Température CPU', '°C'], ['CPU', '%'], ['Mémoire', 'Go'], ['Disque /', '%'], ['Réseau ↓', 'Mo/s'], ['Charge 1 min', '']] as [$label, $unit])
            <x-stat :label="$label" value="—" :unit="$unit" />
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- History chart (STEP-06) --}}
        <x-card title="Historique" class="lg:col-span-2">
            <div class="grid h-40 place-items-center rounded-xl border border-dashed border-emerald-500/30 text-sm text-slate-500 dark:text-slate-400">
                Graphes disponibles prochainement.
            </div>
        </x-card>

        {{-- Containers summary (STEP-10) --}}
        <x-card title="Conteneurs">
            <p class="text-sm text-slate-500 dark:text-slate-400">Aucune donnée pour le moment.</p>
            <x-button :href="route('docker')" variant="secondary" class="mt-4 w-full">Voir les conteneurs</x-button>
        </x-card>
    </div>
</x-layouts.app>
