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

    private function agent(?string $output = null): Agent
    {
        return new Agent(
            'secret',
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
        $agent = new Agent('', fn () => null, fn () => null);

        $this->assertSame(401, $agent->handle(self::request('/status', ''))[0]);
    }

    public function test_unknown_routes_are_not_found(): void
    {
        $agent = $this->agent();

        $this->assertSame(404, $agent->handle(self::request('/reboot'))[0]);
        $this->assertSame(404, $agent->handle(self::request('/status', method: 'POST'))[0]);
        $this->assertSame([], $this->commands);
    }

    public function test_info_reads_the_host_files_through_whitelisted_commands(): void
    {
        $agent = new Agent('secret', fn (array $argv) => match ($argv) {
            Agent::COMMANDS['model'] => "Raspberry Pi 4 Model B Rev 1.5\0",
            Agent::COMMANDS['os'] => "NAME=\"Debian GNU/Linux\"\nPRETTY_NAME=\"Debian GNU/Linux 12 (bookworm)\"\nID=debian\n",
        }, fn () => null);

        [$status, $body] = $agent->handle(self::request('/info'));

        $this->assertSame(200, $status);
        $this->assertSame('Raspberry Pi 4 Model B Rev 1.5', $body['model']);
        $this->assertSame('Debian GNU/Linux 12 (bookworm)', $body['os']);
        $this->assertSame(php_uname('r'), $body['kernel']);
    }

    public function test_info_without_devicetree_has_no_model(): void
    {
        [, $body] = $this->agent()->handle(self::request('/info'));

        $this->assertNull($body['model']);
        $this->assertNull($body['os']);
    }

    public function test_status_parses_vcgencmd_output(): void
    {
        $agent = new Agent('secret', fn (array $argv) => match ($argv) {
            Agent::COMMANDS['throttled'] => "throttled=0x50005\n",
            Agent::COMMANDS['temp'] => "temp=48.3'C\n",
        }, fn () => null);

        $this->assertSame([200, ['throttled' => 0x50005, 'temp' => 48.3]], $agent->handle(self::request('/status')));
    }

    public function test_status_is_null_when_vcgencmd_fails_and_logs_once(): void
    {
        $agent = $this->agent();

        $agent->handle(self::request('/status'));
        [$status, $body] = $agent->handle(self::request('/status?x=1'));

        $this->assertSame([200, ['throttled' => null, 'temp' => null]], [$status, $body]);
        $this->assertSame([['vcgencmd', 'get_throttled'], ['vcgencmd', 'measure_temp']], array_slice($this->commands, 0, 2));
        $this->assertSame(['command failed: throttled', 'command failed: temp'], $this->logs);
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
