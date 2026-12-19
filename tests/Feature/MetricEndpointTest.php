<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetricEndpointTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['occ.metrics.url' => 'http://vm.test:8428']);
    }

    private function fakeMatrix(array $result): void
    {
        Http::fake(['vm.test:8428/api/v1/query_range' => Http::response(['status' => 'success', 'data' => ['resultType' => 'matrix', 'result' => $result]])]);
    }

    public function test_range_returns_the_metric_history(): void
    {
        $this->travelTo(now()->setTimestamp(1_800_000_000));
        $this->fakeMatrix([['metric' => [], 'values' => [[1_799_999_700, '21.5'], [1_800_000_000, 'NaN']]]]);

        $this->signIn()->getJson('/metrics/cpu?period=24h')->assertOk()->assertExactJson([
            'metric' => 'cpu',
            'period' => '24h',
            'step' => 300,
            'start' => 1_800_000_000 - 86400,
            'end' => 1_800_000_000,
            'series' => [['label' => null, 'points' => [[1_799_999_700, 21.5], [1_800_000_000, null]]]],
        ]);
    }

    public function test_range_is_cached_for_one_step(): void
    {
        $this->fakeMatrix([]);
        $this->signIn();

        $this->getJson('/metrics/memory?period=1h')->assertOk();
        $this->getJson('/metrics/memory?period=1h')->assertOk();
        Http::assertSentCount(1);

        $this->getJson('/metrics/memory?period=6h')->assertOk();
        Http::assertSentCount(2);

        $this->travel(16)->seconds();
        $this->getJson('/metrics/memory?period=1h')->assertOk();
        Http::assertSentCount(3);
    }

    public function test_range_validates_metric_and_period(): void
    {
        $this->signIn();

        $this->getJson('/metrics/cpu?period=2h')->assertUnprocessable()->assertJsonValidationErrors('period');
        $this->getJson('/metrics/cpu')->assertUnprocessable()->assertJsonValidationErrors('period');
        $this->getJson('/metrics/nope?period=1h')->assertNotFound();
    }

    public function test_unavailable_metrics_give_a_503_that_is_not_cached(): void
    {
        Http::fakeSequence('vm.test:8428/*')->push('', 503)->push(['status' => 'success', 'data' => ['resultType' => 'matrix', 'result' => []]]);
        $this->signIn();

        $this->getJson('/metrics/cpu?period=1h')->assertStatus(503)->assertJson(['message' => 'Métriques indisponibles.']);
        $this->getJson('/metrics/cpu?period=1h')->assertOk();
    }

    public function test_sparklines_return_the_last_hour_of_tile_metrics_in_one_request(): void
    {
        $this->travelTo(now()->setTimestamp(1_800_000_000));
        $this->fakeMatrix([
            ['metric' => ['occ_metric' => 'cpu'], 'values' => [[1_799_999_940, '10'], [1_800_000_000, '12']]],
            ['metric' => ['occ_metric' => 'disk_usage', 'mountpoint' => '/home'], 'values' => [[1_800_000_000, '80']]],
            ['metric' => ['occ_metric' => 'disk_usage', 'mountpoint' => '/'], 'values' => [[1_800_000_000, '40']]],
        ]);

        $this->signIn()->getJson('/metrics/sparklines')->assertOk()->assertExactJson([
            'cpu_temp' => [],
            'cpu' => [[1_799_999_940, 10], [1_800_000_000, 12]],
            'memory' => [],
            'swap' => [],
            'disk_usage' => [[1_800_000_000, 40]],
            'net_rx' => [],
        ]);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_starts_with($request['query'], 'union(')
            && (int) $request['step'] === 60
            && (int) $request['start'] === 1_800_000_000 - 3600);
    }

    public function test_endpoints_require_authentication(): void
    {
        $this->getJson('/metrics/cpu?period=1h')->assertUnauthorized();
        $this->getJson('/metrics/sparklines')->assertUnauthorized();
        Http::assertNothingSent();
    }
}
