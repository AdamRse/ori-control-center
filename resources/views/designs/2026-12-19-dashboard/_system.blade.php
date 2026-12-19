{{-- System line: uptime + load averages --}}
<dl class="flex flex-wrap gap-x-6 gap-y-1 text-sm">
    <div class="flex gap-1.5"><dt class="opacity-70">En ligne depuis</dt><dd class="font-medium tabular-nums">{{ $m['uptime'] }}</dd></div>
    <div class="flex gap-1.5"><dt class="opacity-70">Charge 1 / 5 / 15 min</dt><dd class="font-medium tabular-nums">{{ implode(' · ', $m['load']) }}</dd></div>
</dl>
