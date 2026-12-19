<?php

namespace Tests\Unit\HostAgent;

use Occ\HostAgent\Agent;
use PHPUnit\Framework\TestCase;

use function Occ\HostAgent\run;

require_once __DIR__.'/../../../.docker/host-agent/agent.php';

class AgentTest extends TestCase
{
    /** @var list<string> */
    private array $logs = [];

    /** @var list<list<string>> */
    private array $commands = [];

    private function agent(?string $output = null, string $hostRoot = '/nonexistent'): Agent
    {
        return new Agent(
            'secret',
            $hostRoot,
            function (array $argv) use ($output) {
                $this->commands[] = $argv;

                return $output;
            },
            fn (string $message) => $this->logs[] = $message,
        );
    }

    private static function request(string $target, ?string $token = 'secret', string $method = 'GET'): string
    {
        return "{$method} {$target} HTTP/1.1\r\nHost: host-agent\r\n".($token === null ? '' : "Authorization: Bearer {$token}\r\n")."\r\n";
    }

    public function test_requests_without_a_valid_token_are_denied_and_logged(): void
    {
        $agent = $this->agent();

        $this->assertSame(401, $agent->handle(self::request('/status', null))[0]);
        $this->assertSame(401, $agent->handle(self::request('/status', 'wrong'))[0]);
        $this->assertSame(401, $agent->handle('garbage')[0]);
        $this->assertCount(3, $this->logs);
        $this->assertSame([], $this->commands);
    }

    public function test_an_empty_token_never_authorizes(): void
    {
        $agent = new Agent('', '/', fn () => null, fn () => null);

        $this->assertSame(401, $agent->handle(self::request('/status', ''))[0]);
    }

    public function test_unknown_routes_are_not_found(): void
    {
        $agent = $this->agent();

        $this->assertSame(404, $agent->handle(self::request('/reboot'))[0]);
        $this->assertSame(404, $agent->handle(self::request('/status', method: 'POST'))[0]);
        $this->assertSame([], $this->commands);
    }

    public function test_run_returns_stdout_of_a_successful_command_without_shell(): void
    {
        $this->assertSame("a;b\n", run(['echo', 'a;b']));
        $this->assertNull(run(['false']));
        $this->assertNull(run(['/nonexistent/binary']));
    }

    public function test_run_kills_commands_exceeding_the_timeout(): void
    {
        $started = microtime(true);

        $this->assertNull(run(['sleep', '5'], 0.2));
        $this->assertLessThan(2, microtime(true) - $started);
    }
}
