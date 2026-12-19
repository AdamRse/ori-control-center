{{--
    Confirmation modal (logic: resources/js/components/confirmModal.js).
    On confirm: dispatches a bubbling "confirmed" event; with :submit="true", also submits the enclosing <form>.
    Usage: <x-modal-confirm title="Redémarrer ?" confirm="Redémarrer" danger><x-slot:trigger><x-button>…</x-button></x-slot:trigger>Texte</x-modal-confirm>
--}}
@props(['title', 'confirm' => 'Confirmer', 'cancel' => 'Annuler', 'danger' => false, 'submit' => false, 'trigger'])
@php($id = 'modal-'.Str::random(8))
<div x-data="confirmModal" @if ($submit) data-submit @endif {{ $attributes->class('inline-block') }}>
    {{-- Trigger --}}
    <div x-on:click="show()">{{ $trigger }}</div>

    {{-- Dialog (teleported: blurred ancestors would trap position:fixed) --}}
    <template x-teleport="body">
        <div x-show="open" x-cloak x-on:keydown.escape.window="cancel()" class="fixed inset-0 z-50 grid place-items-center p-4">
            <div x-show="open" x-transition.opacity x-on:click="cancel()" class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm"></div>
            <div x-show="open" x-transition role="dialog" aria-modal="true" aria-labelledby="{{ $id }}"
                class="relative w-full max-w-md rounded-2xl border border-emerald-500/20 bg-white/90 p-6 shadow-2xl backdrop-blur-xl dark:bg-slate-950/90">
                <h2 id="{{ $id }}" class="text-lg font-semibold">{{ $title }}</h2>
                <div class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $slot }}</div>
                <div class="mt-6 flex justify-end gap-3">
                    <x-button variant="ghost" x-init="registerCancel($el)" x-on:click="cancel()">{{ $cancel }}</x-button>
                    <x-button :variant="$danger ? 'danger' : 'primary'" x-on:click="confirm()">{{ $confirm }}</x-button>
                </div>
            </div>
        </div>
    </template>
</div>
