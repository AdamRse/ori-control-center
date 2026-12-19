{{-- Header: menu button (mobile), hostname, live status, theme switcher, logout --}}
<header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-emerald-500/20 bg-white/30 px-4 backdrop-blur-xl dark:bg-black/30">
    <button type="button" x-on:click="openDrawer()" class="lg:hidden" aria-label="Ouvrir le menu"><x-icon name="menu" class="size-6" /></button>

    {{-- Hostname --}}
    <p class="min-w-0 flex-1 truncate font-semibold" title="Hôte">{{ config('occ.hostname') }}</p>

    {{-- Live status (pages with real-time updates only; resources/js/components/liveStatus.js) --}}
    <p x-data="liveStatus" x-show="status" x-cloak role="status" x-bind:title="label" x-bind:data-status="status"
        class="group inline-flex items-center gap-2 rounded-full px-2.5 py-1 text-xs ring-1 ring-black/5 dark:ring-white/10">
        <span class="size-2 rounded-full bg-slate-400 group-data-[status=connecting]:bg-amber-500 group-data-[status=live]:animate-pulse group-data-[status=live]:bg-emerald-500 group-data-[status=live]:shadow-[0_0_8px] group-data-[status=live]:shadow-emerald-500"></span>
        <span class="hidden opacity-80 sm:inline" x-text="label"></span>
    </p>

    {{-- Theme --}}
    <x-theme-switcher class="bg-white/50! ring-1 ring-black/5 dark:bg-white/10! dark:ring-white/10" />

    {{-- Logout --}}
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm hover:bg-white/50 dark:hover:bg-white/10">
            <x-icon name="log-out" class="size-5" /><span class="hidden sm:inline">Déconnexion</span>
        </button>
    </form>
</header>
