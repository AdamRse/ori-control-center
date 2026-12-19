<?php

namespace App\Services\Metrics;

use App\Services\Host\RaspberryPi;

/** View data of the dashboard page (tiles, storage, system line, Raspberry Pi card, history charts). */
class Dashboard
{
    /** Mountpoint shown in the "Disque /" tile and its sparkline. */
    public const ROOT_MOUNT = '/';

    /** Sparklines: last hour, one point per minute. */
    private const SPARKLINE_SECONDS = 3600;

    private const SPARKLINE_STEP = 60;

    /** History chart tabs: two series each (series colors match the design proposal). */
    private const CHARTS = [
        'cpu' => ['Processeur', [[Metric::Cpu, '#10b981'], [Metric::CpuTemp, '#f59e0b']]],
        'memory' => ['Mémoire', [[Metric::Memory, '#06b6d4'], [Metric::Swap, '#a855f7']]],
        'network' => ['Réseau', [[Metric::NetRx, '#10b981'], [Metric::NetTx, '#3b82f6']]],
        'disk' => ['Disque (I/O)', [[Metric::DiskRead, '#14b8a6'], [Metric::DiskWrite, '#f43f5e']]],
    ];

    public function __construct(
        private readonly MetricsService $metrics,
        private readonly RaspberryPi $pi,
    ) {}

    /**
     * @return array{available: bool, tiles: list<array>, disks: list<array>, system: array<string, string>, pi: array, charts: array, periods: array<string, string>}
     */
    public function data(): array
    {
        return [
            ...$this->state($this->snapshot()),
            'pi' => $this->pi->card(),
            'charts' => $this->charts(),
            'periods' => array_column(array_map(fn (Period $p) => [$p->value, $p->label()], Period::cases()), 1, 0),
        ];
    }

    /**
     * Live update (occ:live): formatted tiles/system/storage/Pi status like the first render + raw values for the curves.
     * VictoriaMetrics errors are not reported here (every tick): available = false, the caller logs state changes.
     *
     * @return array{ts: int, available: bool, values: array<string, mixed>, tiles: list<array>, disks: list<array>, system: array<string, string>, pi: array}
     */
    public function live(): array
    {
        $snapshot = $this->snapshot(report: false);

        return ['ts' => now()->getTimestamp(), 'values' => $snapshot ?? [], ...$this->state($snapshot), 'pi' => $this->pi->status()];
    }

    /** Current values, null when VictoriaMetrics is unavailable. */
    private function snapshot(bool $report = true): ?array
    {
        try {
            return $this->metrics->snapshot();
        } catch (MetricsUnavailableException $e) {
            if ($report) {
                report($e);
            }

            return null;
        }
    }

    /** @return array{available: bool, tiles: list<array>, disks: list<array>, system: array<string, string>} */
    private function state(?array $snapshot): array
    {
        $s = $snapshot ?? [];

        return [
            'available' => $snapshot !== null,
            'tiles' => $this->tiles($s, $snapshot !== null),
            'disks' => $this->disks($s['disk_usage'] ?? []),
            'system' => [
                'uptime' => MetricFormat::format($s['uptime'] ?? null, 's'),
                'load' => implode(' · ', array_map(
                    fn (string $key) => MetricFormat::format($s[$key] ?? null, ''),
                    ['load1', 'load5', 'load15'],
                )),
                'memory' => MetricFormat::format($s['memory_total'] ?? null, 'B'),
            ],
        ];
    }

    /**
     * Last hour of each tile metric (root mountpoint for disk usage), in one VictoriaMetrics request.
     *
     * @return array<string, list<array{0: int, 1: float|null}>>
     *
     * @throws MetricsUnavailableException
     */
    public function sparklines(): array
    {
        $metrics = [Metric::CpuTemp, Metric::Cpu, Metric::Memory, Metric::Swap, Metric::DiskUsage, Metric::NetRx];

        return array_map(
            fn (array $series) => collect($series)->firstWhere(fn (array $s) => in_array($s['label'], [null, self::ROOT_MOUNT], true))['points'] ?? [],
            $this->metrics->recent($metrics, self::SPARKLINE_SECONDS, self::SPARKLINE_STEP),
        );
    }

    /** @return list<array{metric: string, label: string, value: string, unit: string, sub: string, raw: float|null, level: string}> */
    private function tiles(array $s, bool $available): array
    {
        $tile = fn (Metric $metric, ?float $value, string $sub = '', ?string $label = null) => [
            'metric' => $metric->value,
            'label' => $label ?? $metric->label(),
            ...array_combine(['value', 'unit'], MetricFormat::split($value, $metric->unit())),
            'sub' => $sub,
            'raw' => $value,
            'level' => $metric->level($value),
        ];

        [$warn, $crit] = config('occ.thresholds.cpu_temp');
        $root = $s['disk_usage'][self::ROOT_MOUNT] ?? null;
        $memory = isset($s['memory_used'], $s['memory_total'])
            ? MetricFormat::split($s['memory_used'], 'B')[0].' / '.MetricFormat::format($s['memory_total'], 'B')
            : '';

        return [
            $tile(Metric::CpuTemp, $s['cpu_temp'] ?? null, 'seuils '.MetricFormat::number($warn).' / '.MetricFormat::number($crit)."\u{00A0}°C"),
            $tile(Metric::Cpu, $s['cpu'] ?? null, isset($s['load1']) ? 'charge '.MetricFormat::format($s['load1'], '') : ''),
            $tile(Metric::Memory, $s['memory'] ?? null, $memory),
            $tile(Metric::Swap, $s['swap'] ?? null, $available && ($s['swap'] ?? null) === null ? 'non configuré' : ''),
            $tile(Metric::DiskUsage, $root, 'partition racine', 'Disque '.self::ROOT_MOUNT),
            $tile(Metric::NetRx, $s['net_rx'] ?? null, isset($s['net_tx']) ? '↑ '.MetricFormat::format($s['net_tx'], 'B/s') : '', 'Réseau ↓'),
        ];
    }

    /** @return list<array{mount: string, percent: float, value: string, level: string}> */
    private function disks(array $usage): array
    {
        return array_values(array_map(fn (string $mount, ?float $percent) => [
            'mount' => $mount,
            'percent' => max(0, min(100, $percent ?? 0)),
            'value' => MetricFormat::format($percent, '%'),
            'level' => Metric::DiskUsage->level($percent),
        ], array_keys($usage), $usage));
    }

    /** Chart tabs for the front (historyChart component). */
    private function charts(): array
    {
        return array_map(fn (array $chart) => [
            'label' => $chart[0],
            'series' => array_map(fn (array $series) => [
                'metric' => $series[0]->value,
                'label' => $series[0]->label(),
                'unit' => $series[0]->unit(),
                'color' => $series[1],
            ], $chart[1]),
        ], self::CHARTS);
    }
}
