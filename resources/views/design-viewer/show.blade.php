<x-layouts.base :title="$proposal['title']">
    {{-- Header: back link, proposal title/date, theme --}}
    <header class="flex flex-wrap items-center justify-between gap-4 px-4 py-5 lg:px-8">
        <div>
            <a href="{{ route('designs.index') }}" class="text-sm text-slate-500 hover:underline dark:text-slate-400">← Propositions</a>
            <h1 class="text-xl font-semibold">{{ $proposal['title'] }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ $proposal['date']->translatedFormat('j F Y') }}</p>
        </div>
        <x-theme-switcher />
    </header>

    {{-- Variants: each one in 3 frames (1440 / 820 / 390 px), scaled by resources/js/pages/designs.js --}}
    <main data-module="designs" class="space-y-10 px-4 pb-12 lg:px-8">
        @forelse ($proposal['variants'] as $variant)
            @php($url = route('designs.variant', [$proposal['id'], $variant['id']]))
            <section>
                {{-- Variant header: label + fullscreen link --}}
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold"><span class="text-slate-500 dark:text-slate-400">{{ strtoupper($variant['id']) }} ·</span> {{ $variant['label'] }}</h2>
                    <a href="{{ $url }}" target="_blank" class="inline-flex items-center gap-1 text-sm text-slate-600 hover:underline dark:text-slate-300">
                        Plein écran <x-icon name="external-link" class="size-4" />
                    </a>
                </div>

                {{-- Frames: desktop / tablet / smartphone --}}
                <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,6fr)_minmax(0,3fr)_minmax(0,1.6fr)]">
                    @foreach ([1440 => [900, 'Écran large'], 820 => [1180, 'Tablette'], 390 => [844, 'Smartphone']] as $width => [$height, $device])
                        <figure>
                            <figcaption class="mb-1 text-xs text-slate-500 dark:text-slate-400">{{ $device }} · {{ $width }} px</figcaption>
                            <div data-frame data-width="{{ $width }}" data-height="{{ $height }}"
                                class="relative overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
                                style="aspect-ratio: {{ $width }} / {{ $height }}">
                                <iframe src="{{ $url }}" title="{{ $variant['label'] }} — {{ $device }}" loading="lazy"
                                    width="{{ $width }}" height="{{ $height }}" class="absolute top-0 left-0 origin-top-left border-0"></iframe>
                            </div>
                        </figure>
                    @endforeach
                </div>
            </section>
        @empty
            <p class="text-slate-500 dark:text-slate-400">Cette proposition ne contient aucune variante.</p>
        @endforelse
    </main>
</x-layouts.base>
