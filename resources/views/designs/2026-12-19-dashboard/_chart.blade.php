{{-- Static fake chart (stands for uPlot). Params: $chart (see _mock.php), $height (Tailwind class), $legend (bool) --}}
@php
    $height ??= 'h-40';
    $legend ??= true;
    $line = function (float $base, float $amp, float $freq, int $seed) {
        $pts = [];
        for ($i = 0; $i <= 60; $i++) {
            $y = $base + $amp * sin($i * $freq / 6 + $seed) * (0.6 + 0.4 * cos($i / 4 + $seed));
            $pts[] = ($i * 5).','.round(100 - max(2, min(98, $y)), 1);
        }

        return implode(' ', $pts);
    };
@endphp
{{-- Legend: series + current value --}}
@if ($legend)
    <div class="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-xs">
        @foreach ($chart['series'] as [$name, $current, $color])
            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full" style="background: {{ $color }}"></span>{{ $name }} <b class="tabular-nums">{{ $current }}</b></span>
        @endforeach
    </div>
@endif
{{-- Plot --}}
<svg viewBox="0 0 300 100" preserveAspectRatio="none" class="{{ $height }} w-full" aria-hidden="true">
    @foreach ([25, 50, 75] as $y)
        <line x1="0" x2="300" y1="{{ $y }}" y2="{{ $y }}" class="stroke-slate-900/10 dark:stroke-white/10" vector-effect="non-scaling-stroke" />
    @endforeach
    @foreach ($chart['series'] as $i => [$name, $current, $color, $base, $amp, $freq])
        @php($pts = $line($base, $amp, $freq, $i + strlen($chart['title'])))
        @if ($i === 0)
            <polygon points="0,100 {{ $pts }} 300,100" fill="{{ $color }}" fill-opacity=".15" />
        @endif
        <polyline points="{{ $pts }}" fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
    @endforeach
</svg>
{{-- Time axis --}}
<div class="mt-1 flex justify-between text-[0.65rem] tabular-nums opacity-60"><span>hier 14:00</span><span>20:00</span><span>02:00</span><span>08:00</span><span>14:00</span></div>
