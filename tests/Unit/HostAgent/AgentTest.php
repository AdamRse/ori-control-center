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

    /** @param  list<string>  $units */
    private function agent(?string $output = null, array $units = []): Agent
    {
        return new Agent(
            'secret',
            function (array $argv) use ($output) {
                $this->commands[] = $argv;

                return $output;
            },
            fn (string $message) => $this->logs[] = $message,
            $units,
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

    public function test_units_parses_systemctl_show_in_whitelist_order(): void
    {
        $output = "Description=A high performance web server\nLoadState=loaded\nActiveState=active\nSubState=running\n"
            ."UnitFileState=enabled\nActiveEnterTimestamp=@1800000000\nMemoryCurrent=7340032\n\n"
            ."Description=mysql.service\nLoadState=not-found\nActiveState=inactive\nSubState=dead\n"
            ."UnitFileState=\nActiveEnterTimestamp=\nMemoryCurrent=[not set]\n";

        [$status, $body] = $this->agent($output, ['nginx', 'mysql'])->handle(self::request('/units'));

        $this->assertSame(200, $status);
        $this->assertSame(['systemctl', 'show', '--no-pager', '--timestamp=unix',
            '--property=Description,LoadState,ActiveState,SubState,UnitFileState,ActiveEnterTimestamp,MemoryCurrent',
            '--', 'nginx', 'mysql'], $this->commands[0]);
        $this->assertSame([
            'unit' => 'nginx', 'description' => 'A high performance web server', 'load' => 'loaded', 'active' => 'active',
            'sub' => 'running', 'enabled' => 'enabled', 'since' => 1_800_000_000, 'memory' => 7_340_032,
        ], $body['units'][0]);
        $this->assertSame(['not-found', null, null, null], [$body['units'][1]['load'], $body['units'][1]['enabled'], $body['units'][1]['since'], $body['units'][1]['memory']]);
    }

    public function test_units_without_whitelist_runs_nothing(): void
    {
        $this->assertSame([200, ['units' => []]], $this->agent()->handle(self::request('/units')));
        $this->assertSame([], $this->commands);
    }

    public function test_units_reports_a_failing_systemctl(): void
    {
        $this->assertSame(502, $this->agent(null, ['nginx'])->handle(self::request('/units'))[0]);
    }

    public function test_invalid_unit_names_are_dropped_from_the_whitelist(): void
    {
        $agent = $this->agent('', ['nginx', '--force', 'a b', '../x', 'getty@tty1.service']);

        $agent->handle(self::request('/units'));

        $this->assertSame(['--', 'nginx', 'getty@tty1.service'], array_slice($this->commands[0], -3));
        $this->assertSame(['invalid unit ignored: --force', 'invalid unit ignored: a b', 'invalid unit ignored: ../x'], $this->logs);
        $this->assertSame(['nginx', 'mysql'], Agent::parseUnits(' nginx, ,mysql '));
    }

    public function test_whitelisted_unit_actions_are_queued_without_blocking(): void
    {
        $agent = $this->agent('', ['nginx', 'getty@tty1.service']);

        $this->assertSame([202, ['unit' => 'nginx', 'action' => 'restart']], $agent->handle(self::request('/units/nginx/restart', method: 'POST')));
        $this->assertSame(202, $agent->handle(self::request('/units/getty%40tty1.service/stop', method: 'POST'))[0]);
        $this->assertSame([
            ['systemctl', '--no-block', '--no-ask-password', 'restart', '--', 'nginx'],
            ['systemctl', '--no-block', '--no-ask-password', 'stop', '--', 'getty@tty1.service'],
        ], $this->commands);
    }

    public function test_unit_actions_outside_the_whitelist_are_refused(): void
    {
        $agent = $this->agent('', ['nginx']);

        $this->assertSame(403, $agent->handle(self::request('/units/ssh/stop', method: 'POST'))[0]);
        $this->assertSame(404, $agent->handle(self::request('/units/nginx/mask', method: 'POST'))[0]);
        $this->assertSame(404, $agent->handle(self::request('/units/nginx/stop'))[0]);
        $this->assertSame(404, $agent->handle(self::request('/units/a/b/stop', method: 'POST'))[0]);
        $this->assertSame([], $this->commands);
    }

    public function test_failing_unit_action_is_reported(): void
    {
        $this->assertSame(502, $this->agent(null, ['nginx'])->handle(self::request('/units/nginx/start', method: 'POST'))[0]);
    }

    public function test_power_actions_are_queued(): void
    {
        $agent = $this->agent('');

        $this->assertSame([202, ['action' => 'reboot']], $agent->handle(self::request('/power/reboot', method: 'POST')));
        $this->assertSame(202, $agent->handle(self::request('/power/poweroff', method: 'POST'))[0]);
        $this->assertSame(404, $agent->handle(self::request('/power/reboot'))[0]);
        $this->assertSame(404, $agent->handle(self::request('/power/halt', method: 'POST'))[0]);
        $this->assertSame([Agent::COMMANDS['reboot'], Agent::COMMANDS['poweroff']], $this->commands);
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
