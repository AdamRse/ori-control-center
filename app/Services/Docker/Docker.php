<?php

namespace App\Services\Docker;

use App\Services\Metrics\MetricFormat;

/** Docker page: host containers formatted in French, actions refused on OCC's own containers. */
class Docker
{
    public const ACTIONS = ['start', 'stop', 'restart'];

    /** State → [level, label]. "running" is refined by the health check, "exited" by the exit code. */
    private const STATES = [
        'running' => ['ok', 'En marche'],
        'paused' => ['warn', 'En pause'],
        'restarting' => ['warn', 'Redémarrage…'],
        'removing' => ['warn', 'Suppression…'],
        'exited' => ['neutral', 'Arrêté'],
        'created' => ['neutral', 'Créé'],
        'dead' => ['crit', 'Mort'],
    ];

    /** Exit codes of a normal stop (0, SIGINT, SIGTERM): not an error. */
    private const CLEAN_EXIT = [0, 130, 143];

    /** Docker's human durations (go-units HumanDuration) → short French. */
    private const UNITS = ['second' => 's', 'minute' => 'min', 'hour' => 'h', 'day' => 'j', 'week' => 'sem.', 'month' => 'mois', 'year' => 'an'];

    public function __construct(private readonly DockerClient $client) {}

    /**
     * Formatted containers (OCC's own last), with CPU/RAM of the running ones unless $stats is false
     * (fast first render: values are then null). Never throws.
     *
     * @return array{reachable: bool, containers: list<array<string, mixed>>}
     */
    public function containers(bool $stats = true): array
    {
        try {
            $containers = $this->client->containers();
        } catch (DockerUnavailableException) {
            // Not logged (would repeat every live tick): the page shows "docker-proxy injoignable".
            return ['reachable' => false, 'containers' => []];
        }

        $samples = $stats
            ? $this->client->stats(array_values(array_map(
                fn (array $c) => (string) $c['Id'],
                array_filter($containers, fn (array $c) => ($c['State'] ?? null) === 'running'),
            )))
            : [];

        $formatted = array_map(fn (array $c) => self::format($c, $samples[$c['Id'] ?? ''] ?? null), $containers);
        usort($formatted, fn (array $a, array $b) => [$a['protected'], $a['name']] <=> [$b['protected'], $b['name']]);

        return ['reachable' => true, 'containers' => $formatted];
    }

    /**
     * Raw API container by full id, null if unknown.
     *
     * @return ?array<string, mixed>
     *
     * @throws DockerUnavailableException
     */
    public function find(string $id): ?array
    {
        return collect($this->client->containers())->firstWhere('Id', $id);
    }

    /** @param  array<string, mixed>  $container  raw API object */
    public static function isProtected(array $container): bool
    {
        return ($container['Labels']['com.docker.compose.project'] ?? null) === config('occ.docker.project');
    }

    /** @throws DockerUnavailableException */
    public function action(string $id, string $action): void
    {
        $this->client->action($id, $action);
    }

    /**
     * @param  array<string, mixed>  $c  raw API object (GET /containers/json)
     * @param  ?array<string, mixed>  $stats  raw stats sample, null = not requested / not running / failed
     * @return array<string, mixed>
     */
    public static function format(array $c, ?array $stats): array
    {
        $state = (string) ($c['State'] ?? '');
        $status = (string) ($c['Status'] ?? '');
        $health = self::health($c);
        $exit = preg_match('/^Exited \((-?\d+)\)/', $status, $m) ? (int) $m[1] : null;

        [$level, $label] = self::STATES[$state] ?? ['neutral', $state ?: 'Inconnu'];
        if ($state === 'running' && $health === 'unhealthy') {
            [$level, $label] = ['crit', 'Défaillant'];
        } elseif ($state === 'running' && $health === 'starting') {
            [$level, $label] = ['warn', 'Démarrage…'];
        } elseif ($state === 'exited' && $exit !== null && ! in_array($exit, self::CLEAN_EXIT, true)) {
            [$level, $label] = ['crit', "Arrêté (code {$exit})"];
        }

        $protected = self::isProtected($c);
        $labels = $c['Labels'] ?? [];
        $image = (string) ($c['Image'] ?? '');
        [$cpu, $memory, $limit] = self::usage($stats);

        return [
            'id' => (string) ($c['Id'] ?? ''),
            'name' => ltrim((string) ($c['Names'][0] ?? substr((string) ($c['Id'] ?? ''), 0, 12)), '/'),
            'image' => str_starts_with($image, 'sha256:') ? substr($image, 7, 12) : $image,
            'project' => (string) ($labels['com.docker.compose.project'] ?? ''),
            'running' => $state === 'running',
            'level' => $level,
            'state' => $label,
            'status' => $status,
            'since' => self::since($status),
            'cpu' => $cpu === null ? null : MetricFormat::format($cpu, '%'),
            'cpuRaw' => $cpu,
            'memory' => $memory === null ? null : MetricFormat::format($memory, 'B'),
            'memoryLimit' => $limit === null ? '' : MetricFormat::format($limit, 'B'),
            'protected' => $protected,
            'can' => [
                'start' => ! $protected && in_array($state, ['exited', 'created'], true),
                'stop' => ! $protected && in_array($state, ['running', 'restarting', 'paused'], true),
                'restart' => ! $protected && in_array($state, ['running', 'exited', 'restarting'], true),
            ],
        ];
    }

    /** healthy / unhealthy / starting / null: "Health" field (recent APIs), else the Status suffix. */
    private static function health(array $c): ?string
    {
        $health = $c['Health']['Status'] ?? null;
        if (in_array($health, ['healthy', 'unhealthy', 'starting'], true)) {
            return $health;
        }

        return preg_match('/\((healthy|unhealthy|health: starting)\)/', (string) ($c['Status'] ?? ''), $m)
            ? str_replace('health: ', '', $m[1])
            : null;
    }

    /** "Up 3 hours (healthy)" → "3 h" ; "Exited (0) 2 days ago" → "il y a 2 j" ; otherwise "—". */
    public static function since(string $status): string
    {
        if (preg_match('/^Up (.+?)(?: \(.*\))*$/', $status, $m)) {
            return self::duration($m[1]);
        }
        if (preg_match('/^(?:Exited|Restarting) \(-?\d+\) (.+) ago$/', $status, $m)) {
            return 'il y a '.self::duration($m[1]);
        }

        return '—';
    }

    private static function duration(string $human): string
    {
        return match (true) {
            $human === 'Less than a second' => "<\u{00A0}1\u{00A0}s",
            $human === 'About a minute' => "~1\u{00A0}min",
            $human === 'About an hour' => "~1\u{00A0}h",
            (bool) preg_match('/^(\d+) (second|minute|hour|day|week|month|year)s?$/', $human, $m) => $m[1]."\u{00A0}".self::UNITS[$m[2]].($m[2] === 'year' && $m[1] > 1 ? 's' : ''),
            default => $human,
        };
    }

    /**
     * [CPU % of the whole host (0-100), memory bytes without inactive page cache (like docker stats), limit bytes].
     *
     * @param  ?array<string, mixed>  $stats
     * @return array{0: ?float, 1: ?float, 2: ?float}
     */
    private static function usage(?array $stats): array
    {
        if ($stats === null) {
            return [null, null, null];
        }

        $cpuDelta = ($stats['cpu_stats']['cpu_usage']['total_usage'] ?? 0) - ($stats['precpu_stats']['cpu_usage']['total_usage'] ?? 0);
        $systemDelta = ($stats['cpu_stats']['system_cpu_usage'] ?? 0) - ($stats['precpu_stats']['system_cpu_usage'] ?? 0);
        $cpu = $systemDelta > 0 && $cpuDelta >= 0 ? min(100.0, $cpuDelta / $systemDelta * 100) : null;

        $memory = $stats['memory_stats'] ?? [];
        $usage = $memory['usage'] ?? null;
        // cgroup v2: inactive_file ; cgroup v1: total_inactive_file.
        $cache = $memory['stats']['inactive_file'] ?? $memory['stats']['total_inactive_file'] ?? 0;
        $used = is_numeric($usage) ? (float) ($cache < $usage ? $usage - $cache : $usage) : null;
        $limit = is_numeric($memory['limit'] ?? null) && $memory['limit'] > 0 ? (float) $memory['limit'] : null;

        return [$cpu, $used, $limit];
    }
}
