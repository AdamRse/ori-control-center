<?php

namespace App\Services\Metrics;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for the VictoriaMetrics Prometheus-compatible query API.
 * Every failure becomes a MetricsUnavailableException; NaN/Inf values become null.
 */
class VictoriaMetricsClient
{
    public function __construct(
        private readonly string $url,
        private readonly float $timeout,
    ) {}

    /**
     * Instant query.
     *
     * @return list<array{labels: array<string, string>, value: float|null}>
     */
    public function query(string $promql, ?int $time = null): array
    {
        $result = $this->request('query', array_filter(['query' => $promql, 'time' => $time]), 'vector');

        return array_map(fn (array $series) => [
            'labels' => $series['metric'] ?? [],
            'value' => self::toFloat($series['value'][1] ?? null),
        ], $result);
    }

    /**
     * Range query (timestamps in seconds).
     *
     * @return list<array{labels: array<string, string>, points: list<array{0: int, 1: float|null}>}>
     */
    public function queryRange(string $promql, int $start, int $end, int $step): array
    {
        $result = $this->request('query_range', [
            'query' => $promql, 'start' => $start, 'end' => $end, 'step' => $step,
        ], 'matrix');

        return array_map(fn (array $series) => [
            'labels' => $series['metric'] ?? [],
            'points' => array_map(
                fn (array $point) => [(int) $point[0], self::toFloat($point[1] ?? null)],
                $series['values'] ?? [],
            ),
        ], $result);
    }

    /** POST form: queries can be long (grouped snapshot). */
    private function request(string $endpoint, array $params, string $expectedType): array
    {
        try {
            $json = $this->http()->post("/api/v1/{$endpoint}", $params)->throw()->json();
        } catch (ConnectionException|RequestException $e) {
            throw new MetricsUnavailableException("VictoriaMetrics {$endpoint} failed: {$e->getMessage()}", previous: $e);
        }

        if (($json['status'] ?? null) !== 'success' || ($json['data']['resultType'] ?? null) !== $expectedType) {
            throw new MetricsUnavailableException("VictoriaMetrics {$endpoint}: unexpected response (".($json['error'] ?? 'no error message').')');
        }

        return $json['data']['result'] ?? [];
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->url)->asForm()->acceptJson()->timeout($this->timeout)->connectTimeout($this->timeout);
    }

    private static function toFloat(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null; // "NaN", "+Inf", "-Inf", missing
        }

        $float = (float) $value;

        return is_finite($float) ? $float : null;
    }
}
