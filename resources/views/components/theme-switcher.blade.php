{{-- Theme switcher: light / dark / system (logic: resources/js/components/themeSwitcher.js) --}}
<div x-data="themeSwitcher" role="group" aria-label="Thème"
    {{ $attributes->class('inline-flex items-center gap-0.5 rounded-lg bg-slate-100 p-0.5 dark:bg-slate-800') }}>
    @foreach (['light' => ['sun', 'Clair'], 'dark' => ['moon', 'Sombre'], 'system' => ['monitor', 'Système']] as $mode => [$icon, $label])
        <button type="button" title="{{ $label }}" aria-label="Thème {{ strtolower($label) }}"
            x-on:click="set('{{ $mode }}')" x-bind:aria-pressed="mode === '{{ $mode }}'"
            class="rounded-md p-1.5 text-slate-500 transition hover:text-slate-900 aria-pressed:bg-white aria-pressed:text-slate-900 aria-pressed:shadow-sm dark:text-slate-400 dark:hover:text-white dark:aria-pressed:bg-slate-700 dark:aria-pressed:text-white">
            <x-icon :name="$icon" class="size-4" />
        </button>
    @endforeach
</div>
