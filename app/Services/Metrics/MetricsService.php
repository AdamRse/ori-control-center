<?php

namespace App\Services\Metrics;

/** Current values and history of the catalog metrics (see Metric). */
class MetricsService
{
    /** Lookbehind of the current values: 4 scrapes, enough for rate(). */
    private const SNAPSHOT_WINDOW = 60;

    public function __construct(private readonly VictoriaMetricsClient $client) {}

    /**
     * Every metric in one request (MetricsQL union of label_set-tagged queries).
     * Missing data → null (single value) or [] (grouped metric).
     *
     * @return array<string, float|null|array<string, float|null>>
     *
     * @throws MetricsUnavailableException
     */
    public function snapshot(): array
    {
        $queries = array_map(
            fn (Metric $metric) => sprintf('label_set(%s, "occ_metric", "%s")', $metric->query(self::SNAPSHOT_WINDOW), $metric->value),
            Metric::cases(),
        );

        $snapshot = [];
        foreach (Metric::cases() as $metric) {
            $snapshot[$metric->value] = $metric->groupBy() ? [] : null;
        }

        foreach ($this->client->query('union('.implode(', ', $queries).')') as $series) {
            $metric = Metric::tryFrom($series['labels']['occ_metric'] ?? '');

            if (! $metric) {
                continue;
            }

            if ($group = $metric->groupBy()) {
                $snapshot[$metric->value][$series['labels'][$group] ?? ''] = $series['value'];
            } else {
                $snapshot[$metric->value] ??= $series['value'];
            }
        }

        foreach (Metric::cases() as $metric) {
            if ($metric->groupBy()) {
                ksort($snapshot[$metric->value]);
            }
        }

        return $snapshot;
    }

    /**
     * History of one metric over a period, ending now.
     *
     * @return array{metric: string, period: string, step: int, start: int, end: int,
     *     series: list<array{label: string|null, points: list<array{0: int, 1: float|null}>}>}
     *
     * @throws MetricsUnavailableException
     */
    public function range(Metric $metric, Period $period): array
    {
        $step = $period->step();
        $end = now()->getTimestamp();
        $start = $end - $period->seconds();
        // rate()/avg_over_time() must cover the whole step, otherwise values between points are lost.
        $window = max($step, self::SNAPSHOT_WINDOW);

        $series = array_map(fn (array $series) => [
            'label' => $metric->groupBy() ? ($series['labels'][$metric->groupBy()] ?? '') : null,
            'points' => $series['points'],
        ], $this->client->queryRange($metric->query($window), $start, $end, $step));

        return [
            'metric' => $metric->value,
            'period' => $period->value,
            'step' => $step,
            'start' => $start,
            'end' => $end,
            'series' => $series,
        ];
    }

    /**
     * Recent history of several metrics in one request (union of label_set-tagged range queries), ending now.
     *
     * @param  list<Metric>  $metrics
     * @return array<string, list<array{label: string|null, points: list<array{0: int, 1: float|null}>}>>
     *
     * @throws MetricsUnavailableException
     */
    public function recent(array $metrics, int $seconds, int $step): array
    {
        $window = max($step, self::SNAPSHOT_WINDOW);
        $queries = array_map(
            fn (Metric $metric) => sprintf('label_set(%s, "occ_metric", "%s")', $metric->query($window), $metric->value),
            $metrics,
        );
        $end = now()->getTimestamp();

        $recent = array_fill_keys(array_map(fn (Metric $metric) => $metric->value, $metrics), []);

        foreach ($this->client->queryRange('union('.implode(', ', $queries).')', $end - $seconds, $end, $step) as $series) {
            $metric = Metric::tryFrom($series['labels']['occ_metric'] ?? '');

            if ($metric && isset($recent[$metric->value])) {
                $recent[$metric->value][] = [
                    'label' => $metric->groupBy() ? ($series['labels'][$metric->groupBy()] ?? '') : null,
                    'points' => $series['points'],
                ];
            }
        }

        return $recent;
    }
}
