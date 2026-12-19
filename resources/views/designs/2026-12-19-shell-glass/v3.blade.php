{{-- Lagon — sidebar verre émeraude foncé, jauges en arc 270° dégradées --}}
@include('designs.2026-12-19-shell-glass._shell', ['t' => [
    'title' => 'V3 · Lagon',
    'bg' => 'bg-linear-to-br from-cyan-100 via-emerald-50 to-emerald-200 dark:from-slate-950 dark:via-teal-950 dark:to-emerald-950',
    'sidebar' => 'lg:top-0 lg:h-dvh bg-emerald-950/85 text-emerald-50 dark:bg-black/40',
    'header' => 'bg-white/30 dark:bg-slate-950/30',
    'glass' => 'border border-white/70 bg-white/55 shadow-lg shadow-teal-900/10 backdrop-blur-xl dark:border-white/10 dark:bg-white/5',
    'logo' => 'bg-emerald-400 text-emerald-950!',
    'navActive' => 'bg-emerald-400 text-emerald-950',
    'nav' => 'text-emerald-100/80 hover:bg-white/10 hover:text-white',
    'button' => 'bg-emerald-700 hover:bg-emerald-800 dark:bg-emerald-500 dark:hover:bg-emerald-600',
    'gauge' => 'arc',
    'gradient' => true,
    'okStroke' => 'text-emerald-500',
    'okGradient' => ['#2dd4bf', '#059669'],
    'chart' => '#0d9488',
]])
