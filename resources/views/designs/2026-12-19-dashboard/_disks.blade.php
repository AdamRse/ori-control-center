{{-- Storage: one bar per mountpoint --}}
<ul class="space-y-3">
    @foreach ($m['disks'] as [$mount, $pct, $level, $detail])
        <li>
            <div class="mb-1 flex justify-between gap-2 text-sm"><span class="truncate font-mono">{{ $mount }}</span><span class="tabular-nums opacity-75">{{ $detail }} · <b @class(['text-rose-500' => $level === 'crit', 'text-amber-500' => $level === 'warn'])>{{ $pct }} %</b></span></div>
            <div class="h-2 overflow-hidden rounded-full bg-slate-900/10 dark:bg-white/10"><div class="h-full rounded-full shadow-[0_0_8px] {{ $m['levels']['bar'][$level] }}" style="width: {{ $pct }}%"></div></div>
        </li>
    @endforeach
</ul>
