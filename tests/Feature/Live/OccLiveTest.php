<?php

namespace Tests\Feature\Live;

use App\Events\DockerUpdated;
use App\Events\MetricsUpdated;
use App\Events\ServicesUpdated;
use App\Services\Live\ReverbChannels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class OccLiveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['occ.metrics.url' => 'http://vm.test:8428']);
        Event::fake([MetricsUpdated::class, ServicesUpdated::class, DockerUpdated::class]);
    }

    private function channelOccupied(bool|RuntimeException $state, bool $services = false, bool $docker = false): void
    {
        $this->mock(ReverbChannels::class, function ($mock) use ($state, $services, $docker) {
            $expectation = $mock->shouldReceive('occupied')->with('private-metrics');
            $state instanceof RuntimeException ? $expectation->andThrow($state) : $expectation->andReturn($state);
            $expectation = $mock->shouldReceive('occupied')->with('private-services');
            $state instanceof RuntimeException ? $expectation->andThrow($state) : $expectation->andReturn($services);
            $expectation = $mock->shouldReceive('occupied')->with('private-docker');
            $state instanceof RuntimeException ? $expectation->andThrow($state) : $expectation->andReturn($docker);
        });
    }

    private function fakeSnapshot(): void
    {
        $result = array_map(
            fn (string $key, float $value) => ['metric' => ['occ_metric' => $key], 'value' => [1, (string) $value]],
            ['cpu', 'cpu_temp', 'memory'],
            [42.5, 51.2, 91],
        );
        $result[] = ['metric' => ['occ_metric' => 'disk_usage', 'mountpoint' => '/'], 'value' => [1, '12']];

        Http::fake(['vm.test:8428/api/v1/query' => Http::response(['status' => 'success', 'data' => ['resultType' => 'vector', 'result' => $result]])]);
    }

    public function test_nothing_is_queried_nor_broadcast_when_nobody_listens(): void
    {
        Http::fake();
        $this->channelOccupied(false);

        $this->artisan('occ:live', ['--once' => true])->assertSuccessful();

        Http::assertNothingSent();
        Event::assertNotDispatched(MetricsUpdated::class);
        Event::assertNotDispatched(ServicesUpdated::class);
        Event::assertNotDispatched(DockerUpdated::class);
    }

    public function test_containers_are_broadcast_alone_when_only_their_channel_is_occupied(): void
    {
        Http::fake([
            'docker/containers/json*' => Http::response([['Id' => 'abc', 'Names' => ['/web'], 'State' => 'exited', 'Status' => 'Exited (0) 2 days ago']]),
        ]);
        $this->channelOccupied(false, docker: true);

        $this->artisan('occ:live', ['--once' => true])->assertSuccessful();

        Event::assertNotDispatched(MetricsUpdated::class);
        Event::assertNotDispatched(ServicesUpdated::class);
        Event::assertDispatched(DockerUpdated::class, fn (DockerUpdated $event) => $event->payload['reachable'] === true
            && $event->payload['containers'][0]['name'] === 'web');
        Http::assertSentCount(1);
    }

    public function test_services_are_broadcast_alone_when_only_their_channel_is_occupied(): void
    {
        config(['occ.systemd_units' => ['nginx'], 'occ.host_agent.token' => 'secret']);
        Http::fake(['host-agent/units' => Http::response(['units' => [['unit' => 'nginx', 'load' => 'loaded', 'active' => 'failed']]])]);
        $this->channelOccupied(false, services: true);

        $this->artisan('occ:live', ['--once' => true])->assertSuccessful();

        Event::assertNotDispatched(MetricsUpdated::class);
        Event::assertDispatched(ServicesUpdated::class, fn (ServicesUpdated $event) => $event->payload['reachable'] === true
            && $event->payload['units'][0]['state'] === 'En échec');
        Http::assertSentCount(1);
    }

    public function test_current_metrics_are_broadcast_when_the_channel_is_occupied(): void
    {
        $this->fakeSnapshot();
        $this->channelOccupied(true);
        $this->travelTo(now()->setTimestamp(1_800_000_000));

        $this->artisan('occ:live', ['--once' => true])->assertSuccessful();

        Event::assertDispatched(MetricsUpdated::class, function (MetricsUpdated $event) {
            $tiles = collect($event->payload['tiles'])->keyBy('metric');

            return $event->payload['ts'] === 1_800_000_000
                && $event->payload['available'] === true
                && $event->payload['values']['cpu'] === 42.5
                && $event->payload['values']['disk_usage'] === ['/' => 12.0]
                && $tiles['memory']['level'] === 'crit'
                && $tiles['cpu_temp']['value'] === '51,2'
                && $event->payload['disks'][0]['mount'] === '/'
                && isset($event->payload['system']['uptime'])
                && $event->payload['pi']['reachable'] === false
                && $event->payload['pi']['power']['level'] === 'neutral';
        });
    }

    public function test_unavailable_metrics_are_broadcast_and_logged_once(): void
    {
        Http::fake(['*' => Http::response('', 503)]);
        $this->channelOccupied(true);
        Log::spy();

        $this->artisan('occ:live', ['--once' => true])->assertSuccessful();

        Event::assertDispatched(MetricsUpdated::class, fn (MetricsUpdated $event) => $event->payload['available'] === false
            && $event->payload['values'] === []
            && $event->payload['tiles'][0]['value'] === '—');
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message) => str_contains($message, 'VictoriaMetrics'));
    }

    public function test_reverb_failure_is_logged_without_crashing(): void
    {
        Http::fake();
        $this->channelOccupied(new RuntimeException('Connection refused'));
        Log::spy();

        $this->artisan('occ:live', ['--once' => true])->assertSuccessful();

        Http::assertNothingSent();
        Event::assertNotDispatched(MetricsUpdated::class);
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message) => str_contains($message, 'Connection refused'));
    }

    public function test_event_is_broadcast_on_the_private_metrics_channel(): void
    {
        $event = new MetricsUpdated(['ts' => 1]);

        $this->assertEquals([new PrivateChannel('metrics')], $event->broadcastOn());
        $this->assertSame('metrics.updated', $event->broadcastAs());
        $this->assertSame(['ts' => 1], $event->broadcastWith());

        $event = new ServicesUpdated(['units' => []]);
        $this->assertEquals([new PrivateChannel('services')], $event->broadcastOn());
        $this->assertSame('services.updated', $event->broadcastAs());

        $event = new DockerUpdated(['containers' => []]);
        $this->assertEquals([new PrivateChannel('docker')], $event->broadcastOn());
        $this->assertSame('docker.updated', $event->broadcastAs());
    }
}
