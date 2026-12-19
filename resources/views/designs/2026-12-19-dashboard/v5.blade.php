{{-- Cartes domaine — 1 carte par domaine : jauges + graphe réunis --}}
@php($m = include resource_path('views/designs/2026-12-19-dashboard/_mock.php'))
@php($t = $m['tiles'])
@php($domains = [['Processeur', ['temp', 'cpu'], 'cpu'], ['Mémoire', ['mem', 'swap'], 'mem'], ['Réseau', ['net'], 'net'], ['Stockage', ['disk'], 'disk']])
<x-layouts.app>
    {{-- Title + system + period --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-2xl font-semibold">V5 · Cartes domaine</h1><div class="mt-1">@include('designs.2026-12-19-dashboard._system')</div></div>
        @include('designs.2026-12-19-dashboard._periods')
    </div>

    {{-- Domain cards --}}
    <div class="grid gap-4 xl:grid-cols-2">
        @foreach ($domains as [$title, $keys, $chart])
            <section class="p-5 {{ $m['glass'] }}">
                <h2 class="mb-4 font-semibold">{{ $title }}</h2>
                <div class="flex flex-col gap-5 sm:flex-row">
                    {{-- Gauges of the domain --}}
                    <div class="flex shrink-0 justify-center gap-4 sm:flex-col">
                        @foreach ($keys as $key)
                            <div class="flex flex-col items-center text-center">@include('designs.2026-12-19-dashboard._gauge', ['tile' => $t[$key]])<p class="mt-1 text-xs opacity-70">{{ $t[$key]['label'] }}</p></div>
                        @endforeach
                    </div>
                    {{-- Chart (+ mountpoints for storage) --}}
                    <div class="min-w-0 flex-1">
                        @include('designs.2026-12-19-dashboard._chart', ['chart' => $m['charts'][$chart]])
                        @if ($chart === 'disk')
                            <div class="mt-4">@include('designs.2026-12-19-dashboard._disks')</div>
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.app>
