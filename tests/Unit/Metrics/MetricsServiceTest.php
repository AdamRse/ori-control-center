<?php

namespace Tests\Unit\Metrics;

use App\Services\Metrics\Metric;
use App\Services\Metrics\MetricsService;
use App\Services\Metrics\MetricsUnavailableException;
use App\Services\Metrics\Period;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetricsServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['occ.metrics.url' => 'http://vm.test:8428']);
    }

    private function vector(array $result): array
    {
        return ['status' => 'success', 'data' => ['resultType' => 'vector', 'result' => $result]];
    }

    public function test_snapshot_fetches_every_metric_in_one_request(): void
    {
        Http::fake(['vm.test:8428/api/v1/query' => Http::response($this->vector([
            ['metric' => ['occ_metric' => 'cpu'], 'value' => [1, '12.5']],
            ['metric' => ['occ_metric' => 'disk_usage', 'mountpoint' => '/home'], 'value' => [1, '80']],
            ['metric' => ['occ_metric' => 'disk_usage', 'mountpoint' => '/'], 'value' => [1, '40']],
            ['metric' => ['occ_metric' => 'swap'], 'value' => [1, 'NaN']],
            ['metric' => ['occ_metric' => 'unknown'], 'value' => [1, '1']],
        ]))]);

        $snapshot = app(MetricsService::class)->snapshot();

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $query = $request['query'];

            return str_starts_with($query, 'union(')
                && collect(Metric::cases())->every(fn (Metric $m) => str_contains($query, '"occ_metric", "'.$m->value.'")'));
        });

        $this->assertSame(array_column(Metric::cases(), 'value'), array_keys($snapshot));
        $this->assertSame(12.5, $snapshot['cpu']);
        $this->assertSame(['/' => 40.0, '/home' => 80.0], $snapshot['disk_usage']);
        $this->assertNull($snapshot['swap']);
        $this->assertNull($snapshot['cpu_temp']);
    }

    public function test_snapshot_with_no_data_returns_empty_values(): void
    {
        Http::fake(['*' => Http::response($this->vector([]))]);

        $snapshot = app(MetricsService::class)->snapshot();

        $this->assertNull($snapshot['memory']);
        $this->assertSame([], $snapshot['disk_usage']);
    }

    public function test_snapshot_propagates_unavailability(): void
    {
        Http::fake(['*' => Http::response('', 503)]);

        $this->expectException(MetricsUnavailableException::class);
        app(MetricsService::class)->snapshot();
    }

    public function test_range_uses_the_period_step_and_a_window_covering_it(): void
    {
        $this->travelTo(now()->setTimestamp(1_800_000_000));
        Http::fake(['vm.test:8428/api/v1/query_range' => Http::response(['status' => 'success', 'data' => [
            'resultType' => 'matrix',
            'result' => [['metric' => ['mountpoint' => '/'], 'values' => [[1_799_998_200, '40'], [1_800_000_000, '41']]]],
        ]])]);

        $range = app(MetricsService::class)->range(Metric::DiskUsage, Period::Week);

        Http::assertSent(fn (Request $request) => (int) $request['step'] === 1800
            && (int) $request['start'] === 1_800_000_000 - 7 * 86400
            && (int) $request['end'] === 1_800_000_000
            && $request['query'] === Metric::DiskUsage->query(1800));

        $this->assertSame([
            'metric' => 'disk_usage',
            'period' => '7d',
            'step' => 1800,
            'start' => 1_800_000_000 - 7 * 86400,
            'end' => 1_800_000_000,
            'series' => [['label' => '/', 'points' => [[1_799_998_200, 40.0], [1_800_000_000, 41.0]]]],
        ], $range);
    }

    public function test_short_periods_keep_a_one_minute_window_for_rates(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['resultType' => 'matrix', 'result' => [
            ['metric' => [], 'values' => [[1, '5']]],
        ]]])]);

        $range = app(MetricsService::class)->range(Metric::Cpu, Period::Hour);

        Http::assertSent(fn (Request $request) => str_contains($request['query'], '[60s]') && (int) $request['step'] === 15);
        $this->assertNull($range['series'][0]['label']);
    }
}
