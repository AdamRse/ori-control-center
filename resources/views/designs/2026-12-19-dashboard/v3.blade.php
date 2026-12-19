{{-- Héros — grande carte CPU/température en tête, le reste en satellites --}}
@php($m = include resource_path('views/designs/2026-12-19-dashboard/_mock.php'))
@php($t = $m['tiles'])
<x-layouts.app title="V3 · Héros">
    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Hero: temperature + CPU, big gauges and CPU chart --}}
        <section class="p-6 lg:col-span-2 {{ $m['glass'] }}">
            <div class="flex flex-wrap items-center justify-around gap-6">
                @foreach (['temp', 'cpu'] as $key)
                    <div class="flex flex-col items-center">
                        @include('designs.2026-12-19-dashboard._gauge', ['tile' => $t[$key], 'size' => 'lg'])
                        <p class="mt-2 font-medium">{{ $t[$key]['label'] }}</p>
                        <p class="text-xs opacity-60">{{ $t[$key]['sub'] }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-6">@include('designs.2026-12-19-dashboard._chart', ['chart' => $m['charts']['cpu'], 'height' => 'h-32'])</div>
        </section>

        {{-- Satellites: other gauges + system --}}
        <section class="space-y-4 p-5 {{ $m['glass'] }}">
            @foreach (['mem', 'swap', 'disk', 'net'] as $key)
                <div class="flex items-center gap-3">
                    @include('designs.2026-12-19-dashboard._gauge', ['tile' => $t[$key], 'size' => 'sm'])
                    <div class="min-w-0 flex-1"><p class="text-sm opacity-75">{{ $t[$key]['label'] }}</p><p class="text-xs opacity-50">{{ $t[$key]['sub'] }}</p></div>
                    <p class="text-lg font-semibold tabular-nums">{{ $t[$key]['value'] }} <span class="text-xs font-normal opacity-60">{{ $t[$key]['unit'] }}</span></p>
                </div>
            @endforeach
            <div class="border-t border-emerald-500/20 pt-3">@include('designs.2026-12-19-dashboard._system')</div>
        </section>
    </div>

    {{-- Period + other charts --}}
    <div class="flex justify-end">@include('designs.2026-12-19-dashboard._periods')</div>
    <div class="grid gap-4 md:grid-cols-3">
        @foreach (['mem', 'net', 'disk'] as $key)
            <section class="p-5 {{ $m['glass'] }}">
                <h2 class="mb-2 font-semibold">{{ $m['charts'][$key]['title'] }}</h2>
                @include('designs.2026-12-19-dashboard._chart', ['chart' => $m['charts'][$key], 'height' => 'h-28'])
            </section>
        @endforeach
    </div>

    {{-- Storage --}}
    <section class="p-5 {{ $m['glass'] }}"><h2 class="mb-4 font-semibold">Stockage</h2>@include('designs.2026-12-19-dashboard._disks')</section>
</x-layouts.app>
