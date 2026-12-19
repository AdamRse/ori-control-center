{{-- Period selector (static: "24 h" active). Params: $style (pills|tabs) --}}
@php($style ??= 'pills')
<div role="group" aria-label="Période" @class(['inline-flex gap-1 text-sm', 'rounded-xl bg-white/50 p-1 ring-1 ring-emerald-500/20 dark:bg-white/5' => $style === 'pills', 'border-b border-emerald-500/20' => $style === 'tabs'])>
    @foreach ($m['periods'] as $period)
        @php($active = $period === '24 h')
        <button type="button" @class([
            'whitespace-nowrap px-2.5 py-1 tabular-nums transition',
            'rounded-lg' => $style === 'pills',
            'bg-emerald-500 text-white shadow shadow-emerald-500/40' => $active && $style === 'pills',
            '-mb-px border-b-2 border-emerald-500 font-medium text-emerald-700 dark:text-emerald-300' => $active && $style === 'tabs',
            'opacity-70 hover:opacity-100' => ! $active,
        ])>{{ $period }}</button>
    @endforeach
</div>
