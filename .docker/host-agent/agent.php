<?php

/*
 | OCC host-agent: minimal privileged bridge to the host. Plain PHP CLI, no framework, no dependency.
 | Runs in the "host-agent" container (occ/app image, privileged, pid: host, no network).
 | - Listens on a Unix socket only (shared volume, owner OCC_AGENT_SOCKET_UID, mode 0600).
 | - Minimal HTTP/1.0: "Authorization: Bearer <OCC_AGENT_TOKEN>" checked before anything else.
 | - Whitelisted routes only; host commands are fixed argv lists (never a shell), run in the host
 |   mount namespace (nsenter -t 1 -m) with a timeout.
 | Env: OCC_AGENT_TOKEN (required), OCC_AGENT_SOCKET, OCC_AGENT_SOCKET_UID.
 */

declare(strict_types=1);

namespace Occ\HostAgent;

use Closure;

final class Agent
{
    /** Whitelist: "METHOD /path" => handler method. Nothing else is reachable. */
    private const ROUTES = [
        'GET /info' => 'info',
        'GET /status' => 'status',
    ];

    /** Host commands (fixed argv, run by the runner in the host mount namespace). */
    public const COMMANDS = [
        'throttled' => ['vcgencmd', 'get_throttled'],
        'temp' => ['vcgencmd', 'measure_temp'],
        // Host files are read in the host namespace too: PHP would resolve /proc/1/root to the container's /.
        // Absolute devicetree path: /proc/device-tree is a symlink.
        'model' => ['cat', '/sys/firmware/devicetree/base/model'],
        'os' => ['cat', '/etc/os-release'],
    ];

    /** @var array<string, bool> Failing commands: logged once until they succeed again. */
    private array $failing = [];

    /**
     * @param  Closure(list<string>): ?string  $runner  runs a host command, stdout or null on failure
     * @param  Closure(string): void  $log
     */
    public function __construct(
        private readonly string $token,
        private readonly Closure $runner,
        private readonly Closure $log,
    ) {}

    /**
     * Handles a raw HTTP request (head only, no body is ever needed).
     *
     * @return array{0: int, 1: array<string, mixed>} status code + JSON body
     */
    public function handle(string $request): array
    {
        $lines = explode("\r\n", explode("\r\n\r\n", $request, 2)[0]);
        [$method, $target] = explode(' ', array_shift($lines), 3) + ['', ''];

        $headers = [];
        foreach ($lines as $line) {
            [$name, $value] = explode(':', $line, 2) + ['', ''];
            $headers[strtolower(trim($name))] = trim($value);
        }

        if ($this->token === '' || ! hash_equals('Bearer '.$this->token, $headers['authorization'] ?? '')) {
            ($this->log)("denied: {$method} {$target}");

            return [401, ['error' => 'unauthorized']];
        }

        $handler = self::ROUTES[$method.' '.parse_url($target, PHP_URL_PATH)] ?? null;
        if ($handler === null) {
            ($this->log)("unknown route: {$method} {$target}");

            return [404, ['error' => 'not found']];
        }

        return [200, $this->{$handler}()];
    }

    /**
     * Static host description. model: Raspberry Pi devicetree model (null elsewhere, e.g. x86).
     *
     * @return array{model: ?string, os: ?string, kernel: string, arch: string}
     */
    private function info(): array
    {
        $model = rtrim((string) $this->command('model'), "\0\r\n\t ");
        preg_match('/^PRETTY_NAME="?([^"\n]*)"?$/m', (string) $this->command('os'), $os);

        return [
            'model' => $model === '' ? null : $model,
            'os' => ($os[1] ?? '') === '' ? null : $os[1],
            'kernel' => php_uname('r'), // Shared with the host.
            'arch' => php_uname('m'),
        ];
    }

    /**
     * Firmware state (vcgencmd): throttled bit field (e.g. 0x50005) and SoC temperature in °C; null if unavailable.
     *
     * @return array{throttled: ?int, temp: ?float}
     */
    private function status(): array
    {
        $throttled = preg_match('/throttled=0x([0-9a-f]+)/i', (string) $this->command('throttled'), $m) ? hexdec($m[1]) : null;
        $temp = preg_match("/temp=(-?[\d.]+)'C/", (string) $this->command('temp'), $t) ? (float) $t[1] : null;

        return ['throttled' => is_int($throttled) ? $throttled : null, 'temp' => $temp];
    }

    /** Runs a whitelisted host command; failures are logged on state change only. */
    private function command(string $name): ?string
    {
        $output = ($this->runner)(self::COMMANDS[$name]);

        if (($output === null) !== ($this->failing[$name] ?? false)) {
            ($this->log)($output === null ? "command failed: {$name}" : "command recovered: {$name}");
        }
        $this->failing[$name] = $output === null;

        return $output;
    }
}

/**
 * Runs argv (no shell) with a timeout; stdout (max 64 KB) on exit code 0, null otherwise.
 *
 * @param  list<string>  $argv
 */
function run(array $argv, float $timeout = 2.0): ?string
{
    $process = @proc_open($argv, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
    if (! is_resource($process)) {
        return null;
    }

    stream_set_blocking($pipes[1], false);
    $output = '';
    $deadline = microtime(true) + $timeout;

    while (! feof($pipes[1])) {
        $left = $deadline - microtime(true);
        if ($left <= 0 || strlen($output) > 65536) {
            proc_terminate($process, 9);
            fclose($pipes[1]);
            proc_close($process);

            return null;
        }

        $read = [$pipes[1]];
        $write = $except = null;
        if (@stream_select($read, $write, $except, 0, (int) ($left * 1_000_000))) {
            $output .= (string) fread($pipes[1], 8192);
        }
    }

    fclose($pipes[1]);

    return proc_close($process) === 0 ? $output : null;
}

/** Socket server loop (one request at a time: commands are short and bounded by their timeout). */
function serve(): int
{
    $log = static fn (string $message) => fwrite(STDERR, date('c')." host-agent: {$message}\n");
    $token = (string) getenv('OCC_AGENT_TOKEN');
    $path = getenv('OCC_AGENT_SOCKET') ?: '/run/occ-agent/agent.sock';

    if ($token === '') {
        $log('OCC_AGENT_TOKEN is empty, refusing to start.');

        return 1;
    }

    $agent = new Agent(
        $token,
        static fn (array $argv) => run(['nsenter', '-t', '1', '-m', '--', ...$argv]),
        $log,
    );

    @unlink($path);
    umask(0077);
    $server = stream_socket_server('unix://'.$path, $errno, $error);
    if ($server === false) {
        $log("cannot listen on {$path}: {$error}");

        return 1;
    }
    chown($path, (int) (getenv('OCC_AGENT_SOCKET_UID') ?: 0));

    $running = true;
    if (function_exists('pcntl_async_signals')) {
        pcntl_async_signals(true);
        pcntl_signal(SIGTERM, static function () use (&$running) {
            $running = false;
        });
        pcntl_signal(SIGINT, static function () use (&$running) {
            $running = false;
        });
    }

    $log("listening on {$path}");

    while ($running) {
        $connection = @stream_socket_accept($server, 60);
        if ($connection === false) {
            continue; // Timeout or signal.
        }

        stream_set_timeout($connection, 2);
        $request = '';
        while (! str_contains($request, "\r\n\r\n") && strlen($request) < 8192 && ($chunk = fread($connection, 1024)) !== false && $chunk !== '') {
            $request .= $chunk;
        }

        [$status, $body] = $agent->handle($request);
        $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $reason = [200 => 'OK', 401 => 'Unauthorized', 404 => 'Not Found'][$status] ?? 'Error';

        @fwrite($connection, "HTTP/1.0 {$status} {$reason}\r\nContent-Type: application/json\r\nContent-Length: ".strlen($json)."\r\nConnection: close\r\n\r\n{$json}");
        fclose($connection);
    }

    fclose($server);
    @unlink($path);
    $log('stopped');

    return 0;
}

// Entry point only when executed directly (the test suite includes this file).
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(serve());
}
