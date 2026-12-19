<?php

/*
 | OCC host-agent: minimal privileged bridge to the host. Plain PHP CLI, no framework, no dependency.
 | Runs in the "host-agent" container (occ/app image, privileged, pid: host, no network).
 | - Listens on a Unix socket only (shared volume, owner OCC_AGENT_SOCKET_UID, mode 0600).
 | - Minimal HTTP/1.0: "Authorization: Bearer <OCC_AGENT_TOKEN>" checked before anything else.
 | - Whitelisted routes only; host commands are fixed argv lists (never a shell), run in the host
 |   mount namespace (nsenter -t 1 -m) with a timeout.
 | - systemd: only the units of OCC_SYSTEMD_UNITS (comma-separated) can be read or started/stopped/restarted.
 | Env: OCC_AGENT_TOKEN (required), OCC_AGENT_SOCKET, OCC_AGENT_SOCKET_UID, OCC_SYSTEMD_UNITS.
 */

declare(strict_types=1);

namespace Occ\HostAgent;

use Closure;

final class Agent
{
    /** Whitelist: "METHOD /path" regex => handler method (receives the captures). Nothing else is reachable. */
    private const ROUTES = [
        '#^GET /info$#' => 'info',
        '#^GET /status$#' => 'status',
        '#^GET /units$#' => 'units',
        '#^POST /units/([^/]+)/(start|stop|restart)$#' => 'unitAction',
        '#^POST /power/(reboot|poweroff)$#' => 'power',
    ];

    /** systemctl show properties of GET /units (unix timestamps: systemd >= 251, Raspberry Pi OS 12+). */
    private const UNIT_PROPERTIES = 'Description,LoadState,ActiveState,SubState,UnitFileState,ActiveEnterTimestamp,MemoryCurrent';

    /** Valid systemd unit name (also rejects anything that could look like an option). */
    private const UNIT_PATTERN = '/^[A-Za-z0-9_][A-Za-z0-9@._:-]*$/';

    /** Host commands (fixed argv, run by the runner in the host mount namespace). */
    public const COMMANDS = [
        'throttled' => ['vcgencmd', 'get_throttled'],
        'temp' => ['vcgencmd', 'measure_temp'],
        // Host files are read in the host namespace too: PHP would resolve /proc/1/root to the container's /.
        // Absolute devicetree path: /proc/device-tree is a symlink.
        'model' => ['cat', '/sys/firmware/devicetree/base/model'],
        'os' => ['cat', '/etc/os-release'],
        // --no-block: queued by systemd, the agent answers before the host goes down.
        'reboot' => ['systemctl', '--no-block', '--no-ask-password', 'reboot'],
        'poweroff' => ['systemctl', '--no-block', '--no-ask-password', 'poweroff'],
    ];

    /** @var list<string> Whitelisted systemd units (OCC_SYSTEMD_UNITS). */
    private readonly array $units;

    /** @var array<string, bool> Failing commands: logged once until they succeed again. */
    private array $failing = [];

    /**
     * @param  Closure(list<string>): ?string  $runner  runs a host command, stdout or null on failure
     * @param  Closure(string): void  $log
     * @param  list<string>  $units  whitelisted systemd units; invalid names are dropped (and logged)
     */
    public function __construct(
        private readonly string $token,
        private readonly Closure $runner,
        private readonly Closure $log,
        array $units = [],
    ) {
        $valid = [];
        foreach ($units as $unit) {
            if (preg_match(self::UNIT_PATTERN, $unit)) {
                $valid[] = $unit;
            } else {
                $log("invalid unit ignored: {$unit}");
            }
        }
        $this->units = array_values(array_unique($valid));
    }

    /** @return list<string> */
    public static function parseUnits(string $list): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $list))));
    }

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

        $route = $method.' '.parse_url($target, PHP_URL_PATH);
        foreach (self::ROUTES as $pattern => $handler) {
            if (preg_match($pattern, $route, $params)) {
                return $this->{$handler}(...array_map('rawurldecode', array_slice($params, 1)));
            }
        }

        ($this->log)("unknown route: {$method} {$target}");

        return [404, ['error' => 'not found']];
    }

    /**
     * Static host description. model: Raspberry Pi devicetree model (null elsewhere, e.g. x86).
     *
     * @return array{0: int, 1: array{model: ?string, os: ?string, kernel: string, arch: string}}
     */
    private function info(): array
    {
        $model = rtrim((string) $this->command('model'), "\0\r\n\t ");
        preg_match('/^PRETTY_NAME="?([^"\n]*)"?$/m', (string) $this->command('os'), $os);

        return [200, [
            'model' => $model === '' ? null : $model,
            'os' => ($os[1] ?? '') === '' ? null : $os[1],
            'kernel' => php_uname('r'), // Shared with the host.
            'arch' => php_uname('m'),
        ]];
    }

    /**
     * Firmware state (vcgencmd): throttled bit field (e.g. 0x50005) and SoC temperature in °C; null if unavailable.
     *
     * @return array{0: int, 1: array{throttled: ?int, temp: ?float}}
     */
    private function status(): array
    {
        $throttled = preg_match('/throttled=0x([0-9a-f]+)/i', (string) $this->command('throttled'), $m) ? hexdec($m[1]) : null;
        $temp = preg_match("/temp=(-?[\d.]+)'C/", (string) $this->command('temp'), $t) ? (float) $t[1] : null;

        return [200, ['throttled' => is_int($throttled) ? $throttled : null, 'temp' => $temp]];
    }

    /**
     * State of the whitelisted units (one systemctl call, blocks in argument order). since: unix time
     * the unit last became active; memory: bytes. Null when unknown.
     *
     * @return array{0: int, 1: array{units: list<array<string, mixed>>}|array{error: string}}
     */
    private function units(): array
    {
        if ($this->units === []) {
            return [200, ['units' => []]];
        }

        $output = $this->exec('units', ['systemctl', 'show', '--no-pager', '--timestamp=unix', '--property='.self::UNIT_PROPERTIES, '--', ...$this->units]);
        if ($output === null) {
            return [502, ['error' => 'systemctl failed']];
        }

        $blocks = preg_split('/\n\s*\n/', trim($output));
        $units = [];
        foreach ($this->units as $i => $name) {
            $props = [];
            foreach (explode("\n", $blocks[$i] ?? '') as $line) {
                [$key, $value] = explode('=', $line, 2) + ['', ''];
                $props[$key] = trim($value);
            }

            $units[] = [
                'unit' => $name,
                'description' => ($props['Description'] ?? '') ?: null,
                'load' => ($props['LoadState'] ?? '') ?: null,
                'active' => ($props['ActiveState'] ?? '') ?: null,
                'sub' => ($props['SubState'] ?? '') ?: null,
                'enabled' => ($props['UnitFileState'] ?? '') ?: null,
                'since' => preg_match('/^@(\d+)$/', $props['ActiveEnterTimestamp'] ?? '', $m) && $m[1] !== '0' ? (int) $m[1] : null,
                'memory' => ctype_digit($props['MemoryCurrent'] ?? '') ? (int) $props['MemoryCurrent'] : null,
            ];
        }

        return [200, ['units' => $units]];
    }

    /**
     * Queues start/stop/restart of a whitelisted unit (--no-block: the state change arrives with GET /units).
     *
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function unitAction(string $unit, string $action): array
    {
        if (! in_array($unit, $this->units, true)) {
            ($this->log)("unit not allowed: {$action} {$unit}");

            return [403, ['error' => 'unit not allowed']];
        }

        ($this->log)("{$action} {$unit}");

        return $this->exec("{$action} {$unit}", ['systemctl', '--no-block', '--no-ask-password', $action, '--', $unit]) === null
            ? [502, ['error' => 'systemctl failed']]
            : [202, ['unit' => $unit, 'action' => $action]];
    }

    /**
     * Queues a host reboot/poweroff (answered before the host actually goes down).
     *
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function power(string $action): array
    {
        ($this->log)($action);

        return $this->command($action) === null
            ? [502, ['error' => 'systemctl failed']]
            : [202, ['action' => $action]];
    }

    /** Runs a whitelisted host command; failures are logged on state change only. */
    private function command(string $name): ?string
    {
        return $this->exec($name, self::COMMANDS[$name]);
    }

    /** @param  list<string>  $argv  built from constants and whitelisted values only */
    private function exec(string $name, array $argv): ?string
    {
        $output = ($this->runner)($argv);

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
        Agent::parseUnits((string) getenv('OCC_SYSTEMD_UNITS')),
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
        $reason = [200 => 'OK', 202 => 'Accepted', 401 => 'Unauthorized', 403 => 'Forbidden', 404 => 'Not Found', 502 => 'Bad Gateway'][$status] ?? 'Error';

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
