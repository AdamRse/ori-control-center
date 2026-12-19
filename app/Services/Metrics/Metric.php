<?php

namespace App\Services\Metrics;

/**
 * Catalog of the host metrics OCC displays: the single place where PromQL lives.
 * Queries work on the Pi (prod) and on an x86 dev machine. "{w}" = lookbehind window.
 * Gauges use avg_over_time so long periods show averages, not one sample per step.
 */
enum Metric: string
{
    case Cpu = 'cpu';
    case CpuTemp = 'cpu_temp';
    case Memory = 'memory';
    case MemoryUsed = 'memory_used';
    case MemoryTotal = 'memory_total';
    case Swap = 'swap';
    case NetRx = 'net_rx';
    case NetTx = 'net_tx';
    case DiskUsage = 'disk_usage';
    case DiskRead = 'disk_read';
    case DiskWrite = 'disk_write';
    case Load1 = 'load1';
    case Load5 = 'load5';
    case Load15 = 'load15';
    case Uptime = 'uptime';

    public function label(): string
    {
        return match ($this) {
            self::Cpu => 'Processeur',
            self::CpuTemp => 'Température CPU',
            self::Memory => 'Mémoire',
            self::MemoryUsed => 'Mémoire utilisée',
            self::MemoryTotal => 'Mémoire totale',
            self::Swap => 'Swap',
            self::NetRx => 'Réseau (réception)',
            self::NetTx => 'Réseau (émission)',
            self::DiskUsage => 'Espace disque',
            self::DiskRead => 'Disque (lecture)',
            self::DiskWrite => 'Disque (écriture)',
            self::Load1 => 'Charge 1 min',
            self::Load5 => 'Charge 5 min',
            self::Load15 => 'Charge 15 min',
            self::Uptime => 'Disponibilité',
        };
    }

    /** Raw unit of the values ('' = no unit); formatting is the front's job. */
    public function unit(): string
    {
        return match ($this) {
            self::Cpu, self::Memory, self::Swap, self::DiskUsage => '%',
            self::CpuTemp => '°C',
            self::MemoryUsed, self::MemoryTotal => 'B',
            self::NetRx, self::NetTx, self::DiskRead, self::DiskWrite => 'B/s',
            self::Uptime => 's',
            self::Load1, self::Load5, self::Load15 => '',
        };
    }

    /** Visual level ok|warn|crit of a value, from config occ.thresholds ([warn, crit]); always ok without thresholds. */
    public function level(?float $value): string
    {
        [$warn, $crit] = config("occ.thresholds.{$this->value}") ?? [INF, INF];

        return match (true) {
            $value === null => 'ok',
            $value >= $crit => 'crit',
            $value >= $warn => 'warn',
            default => 'ok',
        };
    }

    /** Label splitting the metric into several series (null = single value). */
    public function groupBy(): ?string
    {
        return $this === self::DiskUsage ? 'mountpoint' : null;
    }

    /** PromQL for a lookbehind window in seconds. */
    public function query(int $window): string
    {
        return str_replace('{w}', "{$window}s", match ($this) {
            self::Cpu => '100 * (1 - avg(rate(node_cpu_seconds_total{mode="idle"}[{w}])))',
            // Pi: thermal zone "cpu-thermal"; Intel: "x86_pkg_temp"; otherwise CPU hwmon chips (AMD…).
            self::CpuTemp => 'max(avg_over_time(node_thermal_zone_temp{type=~"cpu-thermal|cpu_thermal|x86_pkg_temp"}[{w}]))'
                .' or max(avg_over_time(node_hwmon_temp_celsius[{w}]) * on(chip) group_left()'
                .' node_hwmon_chip_names{chip_name=~"cpu_thermal|coretemp|k10temp|zenpower"})',
            self::Memory => '100 * (1 - avg_over_time(node_memory_MemAvailable_bytes[{w}]) / avg_over_time(node_memory_MemTotal_bytes[{w}]))',
            self::MemoryUsed => 'avg_over_time(node_memory_MemTotal_bytes[{w}]) - avg_over_time(node_memory_MemAvailable_bytes[{w}])',
            self::MemoryTotal => 'max(node_memory_MemTotal_bytes)',
            // No swap configured → no value (instead of NaN).
            self::Swap => '100 * (1 - avg_over_time(node_memory_SwapFree_bytes[{w}]) / avg_over_time(node_memory_SwapTotal_bytes[{w}]))'
                .' and on(instance) (node_memory_SwapTotal_bytes > 0)',
            self::NetRx => 'sum(rate(node_network_receive_bytes_total[{w}]))',
            self::NetTx => 'sum(rate(node_network_transmit_bytes_total[{w}]))',
            self::DiskUsage => 'max by (mountpoint) (100 * (1 - node_filesystem_avail_bytes / node_filesystem_size_bytes))',
            self::DiskRead => 'sum(rate(node_disk_read_bytes_total[{w}]))',
            self::DiskWrite => 'sum(rate(node_disk_written_bytes_total[{w}]))',
            self::Load1 => 'avg_over_time(node_load1[{w}])',
            self::Load5 => 'avg_over_time(node_load5[{w}])',
            self::Load15 => 'avg_over_time(node_load15[{w}])',
            self::Uptime => 'max(time() - node_boot_time_seconds)',
        });
    }
}
