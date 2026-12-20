<?php

namespace Tests\Feature\Docker;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DockerPageTest extends TestCase
{
    private const WEB_ID = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const OCC_ID = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    private const WEB = ['Id' => self::WEB_ID, 'Names' => ['/web'], 'Image' => 'nginx:1.27', 'State' => 'running',
        'Status' => 'Up 3 hours', 'Labels' => ['com.docker.compose.project' => 'site']];

    private const OCC = ['Id' => self::OCC_ID, 'Names' => ['/occ-app-1'], 'Image' => 'occ/app:latest', 'State' => 'running',
        'Status' => 'Up 2 days (healthy)', 'Labels' => ['com.docker.compose.project' => 'occ']];

    private const STATS = [
        'cpu_stats' => ['cpu_usage' => ['total_usage' => 1_100], 'system_cpu_usage' => 10_000],
        'precpu_stats' => ['cpu_usage' => ['total_usage' => 1_000], 'system_cpu_usage' => 9_000],
        'memory_stats' => ['usage' => 10_485_760, 'stats' => ['inactive_file' => 0], 'limit' => 1_073_741_824],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['occ.docker.project' => 'occ']);
    }

    private function fakeDocker(array $containers = [self::WEB, self::OCC], array $extra = []): void
    {
        Http::fake([
            ...$extra,
            'docker/containers/json*' => Http::response($containers),
            'docker/containers/*/stats*' => Http::response(self::STATS),
        ]);
    }

    public function test_page_renders_the_containers_without_stats(): void
    {
        $this->fakeDocker();

        $this->signIn()->get('/docker')
            ->assertOk()
            ->assertSee('x-data="dockerList(', false)
            ->assertViewHas('containers', fn (array $containers) => array_column($containers, 'name') === ['web', 'occ-app-1']
                && $containers[0]['cpu'] === null && $containers[1]['protected'])
            ->assertSee('Redémarrer');

        Http::assertSentCount(1);
    }

    public function test_page_handles_an_unreachable_proxy(): void
    {
        Http::fake(['docker/*' => Http::failedConnection()]);

        $this->signIn()->get('/docker')->assertOk()->assertSee('docker-proxy injoignable')->assertViewHas('reachable', false);
    }

    public function test_containers_endpoint_includes_cpu_and_memory(): void
    {
        $this->fakeDocker();

        $this->signIn()->getJson('/docker/containers')
            ->assertOk()
            ->assertJsonPath('reachable', true)
            ->assertJsonPath('containers.0.cpuRaw', 10)
            ->assertJsonPath('containers.0.memory', "10,0\u{00A0}Mo");
    }

    public function test_action_is_sent_through_the_proxy_and_returns_the_new_state(): void
    {
        $this->fakeDocker(extra: ['docker/containers/'.self::WEB_ID.'/restart' => Http::response(null, 204)]);

        $this->signIn()->postJson('/docker/'.self::WEB_ID.'/restart')
            ->assertOk()
            ->assertJsonPath('message', 'web redémarré.')
            ->assertJsonPath('containers.0.name', 'web');

        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->url() === 'http://docker/containers/'.self::WEB_ID.'/restart');
    }

    public function test_occ_containers_cannot_be_controlled(): void
    {
        $this->fakeDocker();

        $this->signIn()->postJson('/docker/'.self::OCC_ID.'/stop')->assertForbidden()->assertJsonPath('message', fn (string $m) => str_contains($m, 'OCC'));
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
    }

    public function test_unknown_container_or_invalid_parameters_are_rejected(): void
    {
        $this->fakeDocker();

        $this->signIn()->postJson('/docker/'.str_repeat('c', 64).'/stop')->assertNotFound();
        $this->signIn()->postJson('/docker/web/stop')->assertUnprocessable()->assertJsonValidationErrors('container');
        $this->signIn()->postJson('/docker/'.self::WEB_ID.'/kill')->assertUnprocessable()->assertJsonValidationErrors('action');
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
    }

    public function test_docker_failure_is_reported(): void
    {
        $this->fakeDocker(extra: ['docker/containers/*/stop' => Http::response(['message' => 'boom'], 500)]);

        $this->signIn()->postJson('/docker/'.self::WEB_ID.'/stop')->assertStatus(503)->assertJsonPath('message', fn (string $m) => str_starts_with($m, 'Échec'));
    }

    public function test_guests_cannot_read_nor_act(): void
    {
        Http::fake();

        $this->postJson('/docker/'.self::WEB_ID.'/stop')->assertUnauthorized();
        $this->getJson('/docker/containers')->assertUnauthorized();
        Http::assertNothingSent();
    }
}
