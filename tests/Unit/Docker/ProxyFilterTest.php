<?php

namespace Tests\Unit\Docker;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Security filter of docker-proxy (.docker/docker-proxy/haproxy.cfg): its ACL regexes and "allow" rule are read
 * from the file and replayed here (HAProxy PCRE ≈ preg), so any loosening of the filter fails this test.
 */
class ProxyFilterTest extends TestCase
{
    private const ID = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private static function allowed(string $method, string $path): bool
    {
        $config = file_get_contents(dirname(__DIR__, 3).'/.docker/docker-proxy/haproxy.cfg');
        preg_match_all('/^\s*acl (\w+) path -m reg (\S+)$/m', $config, $acls, PREG_SET_ORDER);
        $regexes = array_column(array_map(fn (array $m) => [$m[1], '#'.$m[2].'#'], $acls), 1, 0);
        preg_match('/^\s*http-request allow if (.+)$/m', $config, $allow);
        preg_match_all('/METH_(GET|POST) (\w+)/', $allow[1], $rules, PREG_SET_ORDER);

        foreach ($rules as [, $ruleMethod, $acl]) {
            if ($ruleMethod === $method && preg_match($regexes[$acl], $path)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, array{string, string, bool}> */
    public static function requests(): array
    {
        return [
            'list' => ['GET', '/containers/json', true],
            'versioned list' => ['GET', '/v1.47/containers/json', true],
            'stats' => ['GET', '/containers/'.self::ID.'/stats', true],
            'start' => ['POST', '/containers/'.self::ID.'/start', true],
            'stop' => ['POST', '/v1.47/containers/web/stop', true],
            'restart' => ['POST', '/containers/web/restart', true],
            'inspect (env = secrets)' => ['GET', '/containers/'.self::ID.'/json', false],
            'logs' => ['GET', '/containers/web/logs', false],
            'archive' => ['GET', '/containers/web/archive', false],
            'export' => ['GET', '/containers/web/export', false],
            'create' => ['POST', '/containers/create', false],
            'exec' => ['POST', '/containers/web/exec', false],
            'kill' => ['POST', '/containers/web/kill', false],
            'delete' => ['DELETE', '/containers/web', false],
            'stop with GET' => ['GET', '/containers/web/stop', false],
            'list with POST' => ['POST', '/containers/json', false],
            'images' => ['GET', '/images/json', false],
            'dot-dot traversal' => ['GET', '/containers/../images/json', false],
            'encoded traversal' => ['POST', '/containers/%2e%2e/start', false],
            'nested path' => ['POST', '/containers/web/x/start', false],
        ];
    }

    #[DataProvider('requests')]
    public function test_only_list_stats_and_start_stop_restart_go_through(string $method, string $path, bool $allowed): void
    {
        $this->assertSame($allowed, self::allowed($method, $path));
    }
}
