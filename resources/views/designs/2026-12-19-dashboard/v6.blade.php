{{-- Sparklines — tuiles avec mini-courbe, graphe détaillé unique en onglets --}}
@php($m = include resource_path('views/designs/2026-12-19-dashboard/_mock.php'))
@php($spark = ['temp' => 'cpu', 'cpu' => 'cpu', 'mem' => 'mem', 'swap' => 'mem', 'disk' => 'disk', 'net' => 'net'])
<x-layouts.app title="V6 · Sparklines">
    {{-- Tiles with value + sparkline --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($m['tiles'] as $key => $tile)
            <div class="overflow-hidden p-4 {{ $m['glass'] }}">
                <p class="text-xs opacity-70">{{ $tile['label'] }}</p>
                <p @class(['text-2xl font-semibold tabular-nums', $m['levels']['stroke'][$tile['level']] => $tile['level'] !== 'ok'])>{{ $tile['value'] }} <span class="text-xs font-normal opacity-60">{{ $tile['unit'] }}</span></p>
                <p class="text-xs opacity-50">{{ $tile['sub'] }}</p>
                @php($c = $m['charts'][$spark[$key]])
                <div class="-mx-4 -mb-4 mt-2 [&>div]:hidden">@include('designs.2026-12-19-dashboard._chart', ['chart' => ['title' => $key, 'series' => [$c['series'][$key === 'temp' || $key === 'swap' ? 1 : 0]]], 'height' => 'h-10', 'legend' => false])</div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        {{-- Detailed chart with domain tabs --}}
        <section class="p-5 xl:col-span-2 {{ $m['glass'] }}">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-1 text-sm">
                    @foreach ($m['charts'] as $key => $chart)
                        <button type="button" @class(['rounded-lg px-3 py-1', 'bg-emerald-500/15 font-medium text-emerald-700 ring-1 ring-emerald-500/40 dark:text-emerald-300' => $key === 'cpu', 'opacity-70 hover:opacity-100' => $key !== 'cpu'])>{{ $chart['title'] }}</button>
                    @endforeach
                </div>
                @include('designs.2026-12-19-dashboard._periods')
            </div>
            @include('designs.2026-12-19-dashboard._chart', ['chart' => $m['charts']['cpu'], 'height' => 'h-64'])
        </section>

        {{-- System + storage --}}
        <section class="space-y-5 p-5 {{ $m['glass'] }}">
            <div><h2 class="mb-2 font-semibold">Système</h2>@include('designs.2026-12-19-dashboard._system')</div>
            <div><h2 class="mb-3 font-semibold">Stockage</h2>@include('designs.2026-12-19-dashboard._disks')</div>
        </section>
    </div>
</x-layouts.app>
