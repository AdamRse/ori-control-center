<?php

namespace Tests\Unit\Metrics;

use App\Services\Metrics\MetricsUnavailableException;
use App\Services\Metrics\VictoriaMetricsClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VictoriaMetricsClientTest extends TestCase
{
    private function client(): VictoriaMetricsClient
    {
        return new VictoriaMetricsClient('http://vm.test:8428', 3);
    }

    public function test_it_is_bound_with_the_configured_url(): void
    {
        config(['occ.metrics.url' => 'http://vm.test:8428']);
        Http::fake(['vm.test:8428/*' => Http::response(['status' => 'success', 'data' => ['resultType' => 'vector', 'result' => []]])]);

        $this->assertSame([], app(VictoriaMetricsClient::class)->query('up'));
    }

    public function test_query_parses_a_vector_and_nulls_non_finite_values(): void
    {
        Http::fake(['vm.test:8428/api/v1/query' => Http::response([
            'status' => 'success',
            'data' => ['resultType' => 'vector', 'result' => [
                ['metric' => ['mountpoint' => '/'], 'value' => [1700000000, '42.5']],
                ['metric' => ['mountpoint' => '/boot'], 'value' => [1700000000, 'NaN']],
                ['metric' => [], 'value' => [1700000000, '+Inf']],
            ]],
        ])]);

        $this->assertSame([
            ['labels' => ['mountpoint' => '/'], 'value' => 42.5],
            ['labels' => ['mountpoint' => '/boot'], 'value' => null],
            ['labels' => [], 'value' => null],
        ], $this->client()->query('some_query', 1700000000));

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request['query'] === 'some_query'
            && (int) $request['time'] === 1700000000);
    }

    public function test_query_range_parses_a_matrix(): void
    {
        Http::fake(['vm.test:8428/api/v1/query_range' => Http::response([
            'status' => 'success',
            'data' => ['resultType' => 'matrix', 'result' => [
                ['metric' => [], 'values' => [[1700000000, '1'], [1700000015, '2.5'], [1700000030, 'NaN']]],
            ]],
        ])]);

        $this->assertSame([
            ['labels' => [], 'points' => [[1700000000, 1.0], [1700000015, 2.5], [1700000030, null]]],
        ], $this->client()->queryRange('q', 1700000000, 1700000030, 15));

        Http::assertSent(fn (Request $request) => (int) $request['start'] === 1700000000
            && (int) $request['end'] === 1700000030
            && (int) $request['step'] === 15);
    }

    public function test_http_errors_become_metrics_unavailable(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error', 'error' => 'bad query'], 422)]);

        $this->expectException(MetricsUnavailableException::class);
        $this->client()->query('(');
    }

    public function test_connection_errors_become_metrics_unavailable(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->expectException(MetricsUnavailableException::class);
        $this->client()->query('up');
    }

    public function test_unexpected_payloads_become_metrics_unavailable(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['resultType' => 'scalar', 'result' => [1, '2']]])]);

        $this->expectException(MetricsUnavailableException::class);
        $this->client()->query('scalar(up)');
    }
}
