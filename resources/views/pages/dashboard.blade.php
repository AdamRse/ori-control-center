{{-- Dashboard (design: /designs/2026-12-19-dashboard, V6 « Sparklines ») --}}
<x-layouts.app title="Tableau de bord" data-module="dashboard" data-sparklines-url="{{ route('metrics.sparklines') }}">
    {{-- Metrics unavailable (VictoriaMetrics down); toggled by live updates --}}
    <div data-unavailable role="alert" @if ($available) hidden @endif class="flex items-center gap-3 rounded-2xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
            <x-icon name="alert-triangle" class="size-5 shrink-0" />
            Métriques indisponibles : la base de séries temporelles ne répond pas.
    </div>

    {{-- Current values: tiles with sparklines --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($tiles as $tile)
            <x-metric-tile :metric="$tile['metric']" :label="$tile['label']" :value="$tile['value']" :unit="$tile['unit']" :sub="$tile['sub']" :level="$tile['level']" />
        @endforeach
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        {{-- History: domain tabs + period selector + chart (resources/js/components/historyChart.js) --}}
        <x-card class="xl:col-span-2" x-data="historyChart" data-charts="{{ json_encode($charts) }}" data-periods="{{ json_encode($periods) }}" data-url="{{ url('metrics') }}">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                {{-- Domain tabs --}}
                <div role="tablist" aria-label="Domaine" class="flex flex-wrap gap-1 text-sm">
                    @foreach ($charts as $key => $chart)
                        <button type="button" role="tab" x-on:click="setChart('{{ $key }}')" x-bind:aria-selected="chart === '{{ $key }}'"
                            class="rounded-lg px-3 py-1 opacity-70 transition hover:opacity-100 aria-selected:bg-emerald-500/15 aria-selected:font-medium aria-selected:text-emerald-700 aria-selected:opacity-100 aria-selected:ring-1 aria-selected:ring-emerald-500/40 dark:aria-selected:text-emerald-300">{{ $chart['label'] }}</button>
                    @endforeach
                </div>

                {{-- Period selector --}}
                <div role="group" aria-label="Période" class="inline-flex gap-1 rounded-xl bg-white/50 p-1 text-sm ring-1 ring-emerald-500/20 dark:bg-white/5">
                    @foreach ($periods as $value => $label)
                        <button type="button" x-on:click="setPeriod('{{ $value }}')" x-bind:aria-pressed="period === '{{ $value }}'"
                            class="rounded-lg px-2.5 py-1 whitespace-nowrap tabular-nums opacity-70 transition hover:opacity-100 aria-pressed:bg-emerald-500 aria-pressed:text-white aria-pressed:opacity-100 aria-pressed:shadow aria-pressed:shadow-emerald-500/40">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            {{-- Legend (current series) --}}
            <div class="mb-2 flex min-h-4 flex-wrap gap-x-4 gap-y-1 text-xs">
                <template x-for="series in legend" x-bind:key="series.metric">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full" x-bind:style="{ background: series.color }"></span><span x-text="series.label"></span><b class="tabular-nums" x-text="series.last"></b></span>
                </template>
            </div>

            {{-- Plot (uPlot) + loading / error overlay --}}
            <div class="relative h-64">
                <div x-ref="plot" class="h-full"></div>
                <p x-show="status !== 'ready'" x-cloak class="absolute inset-0 grid place-items-center text-sm text-slate-500 dark:text-slate-400"
                    x-text="status === 'error' ? 'Historique indisponible.' : status === 'empty' ? 'Aucune donnée sur cette période.' : 'Chargement…'"></p>
            </div>
        </x-card>

        {{-- Right column: system/storage + Raspberry Pi --}}
        <div class="space-y-4">
            {{-- System + storage --}}
            <x-card title="Système">
                {{-- System line: uptime, load, memory --}}
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between gap-2"><dt class="opacity-70">En ligne depuis</dt><dd data-system="uptime" class="font-medium tabular-nums">{{ $system['uptime'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="opacity-70">Charge 1 / 5 / 15 min</dt><dd data-system="load" class="font-medium tabular-nums">{{ $system['load'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="opacity-70">Mémoire totale</dt><dd data-system="memory" class="font-medium tabular-nums">{{ $system['memory'] }}</dd></div>
                </dl>

                {{-- Storage: one bar per mountpoint --}}
                <h3 class="mt-6 mb-3 font-semibold">Stockage</h3>
                <ul class="space-y-3">
                    @forelse ($disks as $disk)
                        <li data-mount="{{ $disk['mount'] }}" data-level="{{ $disk['level'] }}" class="group">
                            <div class="mb-1 flex justify-between gap-2 text-sm"><span class="truncate font-mono">{{ $disk['mount'] }}</span><b data-value class="tabular-nums group-data-[level=warn]:text-amber-500 group-data-[level=crit]:text-rose-500">{{ $disk['value'] }}</b></div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-900/10 dark:bg-white/10"><div data-bar class="h-full rounded-full bg-emerald-500 group-data-[level=warn]:bg-amber-500 group-data-[level=crit]:bg-rose-500" style="width: {{ $disk['percent'] }}%"></div></div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500 dark:text-slate-400">Aucune donnée.</li>
                    @endforelse
                </ul>
            </x-card>

            {{-- Raspberry Pi: host info + firmware power state (host-agent); status updated live --}}
            <x-card title="Raspberry Pi">
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between gap-2"><dt class="opacity-70">Modèle</dt><dd class="text-right font-medium">{{ $pi['model'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="opacity-70">Système</dt><dd class="text-right font-medium">{{ $pi['os'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="opacity-70">Noyau</dt><dd class="text-right font-mono text-xs leading-5">{{ $pi['kernel'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="opacity-70">Temp. SoC (firmware)</dt><dd data-pi="temp" class="font-medium tabular-nums">{{ $pi['temp'] }}</dd></div>
                </dl>

                {{-- Power state: badge (level ok/warn/crit/neutral) + current / since-boot flags --}}
                <div data-pi-power data-level="{{ $pi['power']['level'] }}" class="group mt-4 space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="opacity-70">Alimentation</span>
                        <span data-pi="label" class="inline-flex items-center rounded-full bg-slate-500/15 px-2 py-0.5 text-xs font-medium text-slate-700 group-data-[level=ok]:bg-emerald-500/15 group-data-[level=ok]:text-emerald-700 group-data-[level=warn]:bg-amber-500/15 group-data-[level=warn]:text-amber-700 group-data-[level=crit]:bg-rose-500/15 group-data-[level=crit]:text-rose-700 dark:text-slate-300 dark:group-data-[level=ok]:text-emerald-300 dark:group-data-[level=warn]:text-amber-300 dark:group-data-[level=crit]:text-rose-300">{{ $pi['power']['label'] }}</span>
                    </div>
                    <p data-pi-row="now" @if ($pi['power']['now'] === '') hidden @endif class="text-rose-600 dark:text-rose-400">En cours : <span data-pi="now">{{ $pi['power']['now'] }}</span></p>
                    <p data-pi-row="past" @if ($pi['power']['past'] === '') hidden @endif class="text-amber-700 dark:text-amber-300">Depuis le démarrage : <span data-pi="past">{{ $pi['power']['past'] }}</span></p>
                    <p data-pi-row="note" @if ($pi['note'] === '') hidden @endif class="text-slate-500 dark:text-slate-400"><span data-pi="note">{{ $pi['note'] }}</span></p>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.app>
