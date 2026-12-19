{{-- Guest layout (login): Néon background, theme switcher, centered content --}}
@props(['title' => null])
<x-layouts.base :title="$title">
    @include('partials.app.background')

    {{-- Top bar: theme switcher --}}
    <div class="flex justify-end p-4">
        <x-theme-switcher class="bg-white/50! ring-1 ring-black/5 dark:bg-white/10! dark:ring-white/10" />
    </div>

    {{-- Centered content --}}
    <main {{ $attributes->class('flex min-h-[calc(100dvh-10rem)] items-center justify-center px-4 pb-16') }}>
        {{ $slot }}
    </main>
</x-layouts.base>
