<?php

namespace Tests\Unit\Docker;

use App\Services\Docker\Docker;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DockerTest extends TestCase
{
    private const WEB = ['Id' => 'aaa111', 'Names' => ['/web'], 'Image' => 'nginx:1.27', 'State' => 'running',
        'Status' => 'Up 3 hours (healthy)', 'Labels' => ['com.docker.compose.project' => 'site']];

    /** 25 % of the host CPU, 100 Mo used + 20 Mo of inactive page cache, 512 Mo limit. */
    private const STATS = [
        'cpu_stats' => ['cpu_usage' => ['total_usage' => 1_250], 'system_cpu_usage' => 10_000],
        'precpu_stats' => ['cpu_usage' => ['total_usage' => 1_000], 'system_cpu_usage' => 9_000],
        'memory_stats' => ['usage' => 125_829_120, 'stats' => ['inactive_file' => 20_971_520], 'limit' => 536_870_912],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['occ.docker.project' => 'occ']);
    }

    private static function plain(?string $value): ?string
    {
        return $value === null ? null : str_replace("\u{00A0}", ' ', $value);
    }

    public function test_running_container_is_formatted_with_its_usage(): void
    {
        $c = Docker::format(self::WEB, self::STATS);

        $this->assertSame(['web', 'nginx:1.27', 'site', 'ok', 'En marche', '3 h'], [$c['name'], $c['image'], $c['project'], $c['level'], $c['state'], self::plain($c['since'])]);
        $this->assertSame(['25 %', 25.0, '100 Mo', '512 Mo'], [self::plain($c['cpu']), $c['cpuRaw'], self::plain($c['memory']), self::plain($c['memoryLimit'])]);
        $this->assertFalse($c['protected']);
        $this->assertSame(['start' => false, 'stop' => true, 'restart' => true], $c['can']);
    }

    public function test_usage_is_null_without_stats_and_cgroup_v1_cache_is_handled(): void
    {
        $c = Docker::format(self::WEB, null);
        $this->assertSame([null, null, ''], [$c['cpu'], $c['memory'], $c['memoryLimit']]);

        $v1 = [...self::STATS, 'memory_stats' => ['usage' => 3_145_728, 'stats' => ['total_inactive_file' => 1_048_576]]];
        $this->assertSame('2,00 Mo', self::plain(Docker::format(self::WEB, $v1)['memory']));
    }

    public function test_health_and_states_set_the_level(): void
    {
        $level = fn (array $overrides) => array_values(array_intersect_key(Docker::format([...self::WEB, ...$overrides], null), ['level' => 0, 'state' => 0]));

        $this->assertSame(['crit', 'Défaillant'], $level(['Status' => 'Up 2 days (unhealthy)']));
        $this->assertSame(['warn', 'Démarrage…'], $level(['Health' => ['Status' => 'starting'], 'Status' => 'Up 5 seconds']));
        $this->assertSame(['warn', 'En pause'], $level(['State' => 'paused', 'Status' => 'Up 2 minutes (Paused)']));
        $this->assertSame(['neutral', 'Arrêté'], $level(['State' => 'exited', 'Status' => 'Exited (143) 2 days ago']));
        $this->assertSame(['crit', 'Arrêté (code 1)'], $level(['State' => 'exited', 'Status' => 'Exited (1) About an hour ago']));
        $this->assertSame(['crit', 'Mort'], $level(['State' => 'dead', 'Status' => 'Dead']));
    }

    public function test_docker_durations_are_translated(): void
    {
        $since = fn (string $status) => self::plain(Docker::since($status));

        $this->assertSame('< 1 s', $since('Up Less than a second'));
        $this->assertSame('~1 min', $since('Up About a minute (health: starting)'));
        $this->assertSame('2 sem.', $since('Up 2 weeks (Paused)'));
        $this->assertSame('3 ans', $since('Up 3 years'));
        $this->assertSame('il y a 5 j', $since('Exited (0) 5 days ago'));
        $this->assertSame('il y a ~1 h', $since('Restarting (1) About an hour ago'));
        $this->assertSame('—', $since('Created'));
    }

    public function test_occ_containers_are_protected_and_listed_last(): void
    {
        $occ = [...self::WEB, 'Id' => 'bbb222', 'Names' => ['/occ-app-1'], 'Labels' => ['com.docker.compose.project' => 'occ']];
        $stopped = [...self::WEB, 'Id' => 'ccc333', 'Names' => ['/zz'], 'State' => 'exited', 'Status' => 'Exited (0) 1 minute ago'];
        Http::fake([
            'docker/containers/json*' => Http::response([$occ, $stopped, self::WEB]),
            'docker/containers/*/stats*' => Http::response(self::STATS),
        ]);

        $result = app(Docker::class)->containers();

        $this->assertTrue($result['reachable']);
        $this->assertSame(['web', 'zz', 'occ-app-1'], array_column($result['containers'], 'name'));
        $this->assertSame(['start' => false, 'stop' => false, 'restart' => false], $result['containers'][2]['can']);
        $this->assertSame(['start' => true, 'stop' => false, 'restart' => true], $result['containers'][1]['can']);
        // Stats only for running containers, through the socket.
        Http::assertSentCount(3);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'ccc333'));
        Http::assertSent(fn (Request $request) => $request->url() === 'http://docker/containers/aaa111/stats?stream=false');
    }

    public function test_a_failed_stats_request_only_blanks_that_container(): void
    {
        Http::fake([
            'docker/containers/json*' => Http::response([self::WEB]),
            'docker/containers/*/stats*' => Http::response('', 500),
        ]);

        $result = app(Docker::class)->containers();

        $this->assertSame([true, null], [$result['reachable'], $result['containers'][0]['cpu']]);
    }

    public function test_first_render_skips_stats_and_unreachable_proxy_is_reported(): void
    {
        Http::fake(['docker/containers/json*' => Http::response([self::WEB])]);
        app(Docker::class)->containers(stats: false);
        Http::assertSentCount(1);

        Http::fake(['docker/*' => Http::failedConnection()]);
        $this->assertSame(['reachable' => false, 'containers' => []], app(Docker::class)->containers());
    }
}
