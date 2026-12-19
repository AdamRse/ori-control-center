{{-- Compact — jauges latérales denses, graphes empilés pleine largeur --}}
@php($m = include resource_path('views/designs/2026-12-19-dashboard/_mock.php'))
<x-layouts.app>
    {{-- Title + period selector --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">V2 · Compact</h1>
        @include('designs.2026-12-19-dashboard._periods', ['style' => 'tabs'])
    </div>

    {{-- Compact tiles: small ring + value --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
        @foreach ($m['tiles'] as $tile)
            <div class="flex items-center gap-3 p-3 {{ $m['glass'] }}">
                @include('designs.2026-12-19-dashboard._gauge', ['tile' => $tile, 'size' => 'sm'])
                <div class="min-w-0">
                    <p class="truncate text-xs opacity-70">{{ $tile['label'] }}</p>
                    <p @class(['text-xl font-semibold tabular-nums', $m['levels']['stroke'][$tile['level']] => $tile['level'] !== 'ok'])>{{ $tile['value'] }} <span class="text-xs font-normal opacity-60">{{ $tile['unit'] }}</span></p>
                    <p class="truncate text-xs opacity-50">{{ $tile['sub'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- System + storage strip --}}
    <section class="grid gap-4 p-4 md:grid-cols-2 {{ $m['glass'] }}">
        <div class="space-y-2"><h2 class="font-semibold">Système</h2>@include('designs.2026-12-19-dashboard._system')</div>
        <div><h2 class="mb-2 font-semibold">Stockage</h2>@include('designs.2026-12-19-dashboard._disks')</div>
    </section>

    {{-- Charts stacked, full width --}}
    @foreach ($m['charts'] as $chart)
        <section class="p-4 {{ $m['glass'] }}">
            <div class="flex flex-wrap items-baseline justify-between gap-2"><h2 class="font-semibold">{{ $chart['title'] }}</h2></div>
            @include('designs.2026-12-19-dashboard._chart', ['chart' => $chart, 'height' => 'h-28'])
        </section>
    @endforeach
</x-layouts.app>
