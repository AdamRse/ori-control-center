{{-- Colonnes — colonne de valeurs à gauche, graphes à droite --}}
@php($m = include resource_path('views/designs/2026-12-19-dashboard/_mock.php'))
<x-layouts.app title="V4 · Colonnes">
    <div class="grid gap-4 lg:grid-cols-[20rem_1fr]">
        {{-- Left column: current values + storage --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <section class="divide-y divide-emerald-500/15 {{ $m['glass'] }}">
                @foreach ($m['tiles'] as $tile)
                    <div class="flex items-center gap-3 px-4 py-3">
                        @include('designs.2026-12-19-dashboard._gauge', ['tile' => $tile, 'size' => 'sm'])
                        <div class="min-w-0 flex-1"><p class="truncate text-sm">{{ $tile['label'] }}</p><p class="truncate text-xs opacity-50">{{ $tile['sub'] }}</p></div>
                        <p @class(['text-lg font-semibold tabular-nums', $m['levels']['stroke'][$tile['level']] => $tile['level'] !== 'ok'])>{{ $tile['value'] }}<span class="ml-0.5 text-xs font-normal opacity-60">{{ $tile['unit'] }}</span></p>
                    </div>
                @endforeach
                <div class="px-4 py-3">@include('designs.2026-12-19-dashboard._system')</div>
            </section>
            <section class="p-4 {{ $m['glass'] }}"><h2 class="mb-3 font-semibold">Stockage</h2>@include('designs.2026-12-19-dashboard._disks')</section>
        </aside>

        {{-- Right column: period + charts --}}
        <div class="min-w-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-lg font-semibold">Historique</h2>@include('designs.2026-12-19-dashboard._periods')</div>
            <div class="grid gap-4 2xl:grid-cols-2">
                @foreach ($m['charts'] as $chart)
                    <section class="p-5 {{ $m['glass'] }}"><h3 class="mb-2 font-semibold">{{ $chart['title'] }}</h3>@include('designs.2026-12-19-dashboard._chart', ['chart' => $chart])</section>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.app>
