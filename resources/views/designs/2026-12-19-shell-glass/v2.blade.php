{{-- Aurore — halos colorés flous derrière le verre, anneaux en dégradé émeraude → cyan --}}
@include('designs.2026-12-19-shell-glass._shell', ['t' => [
    'title' => 'V2 · Aurore',
    'bg' => 'bg-linear-to-br from-slate-200 via-emerald-100 to-cyan-100 dark:from-slate-950 dark:to-slate-950',
    'blobs' => ['-top-32 -left-24 size-[32rem] bg-emerald-300/60 dark:bg-emerald-600/25', 'top-1/3 -right-32 size-[30rem] bg-cyan-300/60 dark:bg-cyan-600/20', '-bottom-40 left-1/3 size-[28rem] bg-violet-300/50 dark:bg-violet-700/20'],
    'sidebar' => 'lg:top-0 lg:h-dvh border-r border-white/50 bg-white/40 max-lg:bg-white/90 dark:border-white/10 dark:bg-slate-950/40 max-lg:dark:bg-slate-900/95',
    'header' => 'bg-white/30 dark:bg-slate-950/30',
    'glass' => 'border border-white/60 bg-white/35 shadow-xl shadow-slate-900/5 backdrop-blur-2xl dark:border-white/10 dark:bg-white/[0.04]',
    'logo' => 'bg-linear-to-br from-emerald-500 to-cyan-500',
    'navActive' => 'bg-white/70 text-emerald-700 shadow-sm dark:bg-white/10 dark:text-emerald-300',
    'nav' => 'text-slate-600 hover:bg-white/50 dark:text-slate-300 dark:hover:bg-white/5',
    'button' => 'bg-linear-to-r from-emerald-500 to-cyan-500 hover:opacity-90',
    'gauge' => 'ring',
    'gradient' => true,
    'okStroke' => 'text-emerald-500',
    'okGradient' => ['#34d399', '#22d3ee'],
    'chart' => '#14b8a6',
]])
