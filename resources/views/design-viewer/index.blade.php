<x-layouts.base title="Propositions de design">
    {{-- Header: title + theme --}}
    <header class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-6">
        <h1 class="text-xl font-semibold">Propositions de design</h1>
        <x-theme-switcher />
    </header>

    {{-- Proposals list (auto-discovered in resources/views/designs/) --}}
    <main class="mx-auto max-w-5xl px-4 pb-10">
        @forelse ($proposals as $proposal)
            <a href="{{ route('designs.show', $proposal['id']) }}"
                class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white p-4 transition hover:border-slate-400 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-600">
                <span>
                    <span class="block font-medium">{{ $proposal['title'] }}</span>
                    <span class="text-sm text-slate-500 dark:text-slate-400">{{ $proposal['date']->translatedFormat('j F Y') }}</span>
                </span>
                <span class="text-sm text-slate-500 dark:text-slate-400">{{ trans_choice(':count variante|:count variantes', $proposal['variants']->count()) }}</span>
            </a>
        @empty
            <p class="text-slate-500 dark:text-slate-400">Aucune proposition pour le moment.</p>
        @endforelse
    </main>
</x-layouts.base>
