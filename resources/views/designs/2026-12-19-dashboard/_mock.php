<?php

// Fake data shared by the variants of this proposal (no backend call).
return [
    'tiles' => [
        'temp' => ['label' => 'Température CPU', 'value' => '52,3', 'unit' => '°C', 'pct' => 65, 'level' => 'ok', 'sub' => 'seuils 70 / 80 °C'],
        'cpu' => ['label' => 'Processeur', 'value' => '18', 'unit' => '%', 'pct' => 18, 'level' => 'ok', 'sub' => '4 cœurs'],
        'mem' => ['label' => 'Mémoire', 'value' => '78', 'unit' => '%', 'pct' => 78, 'level' => 'warn', 'sub' => '3,1 / 4 Go'],
        'swap' => ['label' => 'Swap', 'value' => '12', 'unit' => '%', 'pct' => 12, 'level' => 'ok', 'sub' => '60 / 512 Mo'],
        'disk' => ['label' => 'Disque /', 'value' => '87', 'unit' => '%', 'pct' => 87, 'level' => 'crit', 'sub' => '25,1 / 29 Go'],
        'net' => ['label' => 'Réseau', 'value' => '1,24', 'unit' => 'Mo/s ↓', 'pct' => null, 'level' => 'ok', 'sub' => '↑ 182 Ko/s'],
    ],
    'load' => ['0,42', '0,38', '0,35'],
    'uptime' => '12 j 4 h',
    'disks' => [
        ['/', 87, 'crit', '25,1 / 29 Go'],
        ['/boot/firmware', 14, 'ok', '72 / 510 Mo'],
        ['/mnt/usb', 46, 'ok', '214 / 466 Go'],
    ],
    'periods' => ['1 h', '6 h', '24 h', '7 j', '30 j', '1 an'],
    'charts' => [
        'cpu' => ['title' => 'Processeur', 'series' => [['CPU', '18 %', '#10b981', 22, 14, 1.3], ['Température', '52,3 °C', '#f59e0b', 55, 6, 0.5]]],
        'mem' => ['title' => 'Mémoire', 'series' => [['RAM', '78 %', '#06b6d4', 72, 6, 0.4], ['Swap', '12 %', '#a855f7', 12, 3, 0.2]]],
        'net' => ['title' => 'Réseau', 'series' => [['Réception', '1,24 Mo/s', '#10b981', 35, 25, 2.1], ['Émission', '182 Ko/s', '#3b82f6', 12, 8, 1.7]]],
        'disk' => ['title' => 'Disque (I/O)', 'series' => [['Lecture', '420 Ko/s', '#14b8a6', 20, 18, 2.6], ['Écriture', '1,8 Mo/s', '#f43f5e', 30, 22, 1.9]]],
    ],
    'levels' => [
        'stroke' => ['ok' => 'text-emerald-500 dark:text-emerald-400', 'warn' => 'text-amber-500', 'crit' => 'text-rose-500'],
        'bar' => ['ok' => 'bg-emerald-500', 'warn' => 'bg-amber-500', 'crit' => 'bg-rose-500'],
    ],
    'glass' => 'rounded-2xl border border-emerald-500/20 bg-white/45 shadow-[0_0_30px_-12px] shadow-emerald-500/40 backdrop-blur-xl dark:bg-emerald-950/20',
];
