{{-- Header: menu button (mobile), hostname, theme switcher, logout --}}
<header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-emerald-500/20 bg-white/30 px-4 backdrop-blur-xl dark:bg-black/30">
    <button type="button" x-on:click="openDrawer()" class="lg:hidden" aria-label="Ouvrir le menu"><x-icon name="menu" class="size-6" /></button>

    {{-- Hostname --}}
    <p class="min-w-0 truncate font-semibold" title="Hôte">{{ config('occ.hostname') }}</p>

    {{-- Theme --}}
    <x-theme-switcher class="ml-auto bg-white/50! ring-1 ring-black/5 dark:bg-white/10! dark:ring-white/10" />

    {{-- Logout (route added with authentication, STEP-03) --}}
    @if (Route::has('logout'))
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm hover:bg-white/50 dark:hover:bg-white/10">
                <x-icon name="log-out" class="size-5" /><span class="hidden sm:inline">Déconnexion</span>
            </button>
        </form>
    @endif
</header>
