{{-- Glass card. Usage: <x-card title="CPU"><x-slot:actions>…</x-slot:actions>…</x-card> --}}
@props(['title' => null, 'actions' => null])
<section {{ $attributes->class('rounded-2xl border border-emerald-500/20 bg-white/45 p-5 shadow-[0_0_30px_-12px] shadow-emerald-500/40 backdrop-blur-xl dark:bg-emerald-950/20') }}>
    {{-- Card header: title + actions --}}
    @if ($title || $actions)
        <div class="mb-4 flex items-center justify-between gap-3">
            @if ($title)
                <h2 class="font-semibold">{{ $title }}</h2>
            @endif
            @if ($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endif
        </div>
    @endif

    {{-- Card body --}}
    {{ $slot }}
</section>
