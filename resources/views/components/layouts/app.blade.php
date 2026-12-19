{{-- App layout (design: /designs/2026-12-19-shell-glass, V5 « Néon »): background, sidebar, header, content --}}
@props(['title' => null])
<x-layouts.base :title="$title">
    {{-- Background: fixed gradient + blurred emerald glows --}}
    <div class="fixed inset-0 -z-10 overflow-hidden bg-linear-to-b from-slate-200 via-emerald-100 to-slate-300 dark:from-black dark:via-slate-950 dark:to-black" aria-hidden="true">
        <div class="absolute top-10 left-1/4 size-96 rounded-full bg-emerald-400/40 blur-3xl dark:bg-emerald-500/20"></div>
        <div class="absolute right-10 bottom-0 size-80 rounded-full bg-lime-300/40 blur-3xl dark:bg-teal-500/15"></div>
    </div>

    <div x-data="appShell" x-on:keydown.escape.window="closeDrawer()" class="flex min-h-dvh">
        {{-- Mobile overlay (drawer open) --}}
        <div x-show="drawer" x-cloak x-transition.opacity x-on:click="closeDrawer()" class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-sm lg:hidden"></div>

        @include('partials.app.sidebar')

        <div class="flex min-w-0 flex-1 flex-col">
            @include('partials.app.header')

            {{-- Page content --}}
            <main {{ $attributes->class('flex-1 space-y-6 p-4 lg:p-8') }}>
                @if ($title)
                    <h1 class="text-2xl font-semibold">{{ $title }}</h1>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
