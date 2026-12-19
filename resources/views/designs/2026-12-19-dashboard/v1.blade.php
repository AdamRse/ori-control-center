{{-- Classique — rangée de jauges, grille 2×2 de graphes, stockage à côté --}}
@php($m = include resource_path('views/designs/2026-12-19-dashboard/_mock.php'))
<x-layouts.app title="V1 · Classique">
    {{-- System line --}}
    @include('designs.2026-12-19-dashboard._system')

    {{-- Gauges row --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($m['tiles'] as $tile)
            <div class="flex flex-col items-center p-4 text-center {{ $m['glass'] }}">
                @include('designs.2026-12-19-dashboard._gauge', ['tile' => $tile])
                <p class="mt-2 text-sm opacity-75">{{ $tile['label'] }}</p>
                <p class="text-xs opacity-50">{{ $tile['sub'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- History: period selector + 2×2 charts --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Historique</h2>
        @include('designs.2026-12-19-dashboard._periods')
    </div>
    <div class="grid gap-4 xl:grid-cols-3">
        <div class="grid gap-4 md:grid-cols-2 xl:col-span-2">
            @foreach ($m['charts'] as $chart)
                <section class="p-5 {{ $m['glass'] }}">
                    <h3 class="mb-2 font-semibold">{{ $chart['title'] }}</h3>
                    @include('designs.2026-12-19-dashboard._chart', ['chart' => $chart])
                </section>
            @endforeach
        </div>

        {{-- Storage --}}
        <section class="p-5 {{ $m['glass'] }}">
            <h3 class="mb-4 font-semibold">Stockage</h3>
            @include('designs.2026-12-19-dashboard._disks')
        </section>
    </div>
</x-layouts.app>
