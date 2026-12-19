<?php

namespace App\Services\Host;

use App\Services\Metrics\MetricFormat;
use Illuminate\Support\Carbon;

/** Services page: whitelisted systemd units (OCC_SYSTEMD_UNITS) read and controlled through the host-agent. */
class Systemd
{
    public const ACTIONS = ['start', 'stop', 'restart'];

    public const POWER_ACTIONS = ['reboot', 'poweroff'];

    /** ActiveState → [level, label]. */
    private const STATES = [
        'active' => ['ok', 'Actif'],
        'reloading' => ['warn', 'Rechargement…'],
        'activating' => ['warn', 'Démarrage…'],
        'deactivating' => ['warn', 'Arrêt…'],
        'failed' => ['crit', 'En échec'],
        'inactive' => ['neutral', 'Arrêté'],
    ];

    /** UnitFileState → label. */
    private const ENABLED = [
        'enabled' => 'Au démarrage',
        'enabled-runtime' => 'Au démarrage (temporaire)',
        'disabled' => 'Manuel',
        'static' => 'Statique',
        'indirect' => 'Indirect',
        'generated' => 'Généré',
        'masked' => 'Masqué',
    ];

    public function __construct(private readonly HostAgentClient $agent) {}

    /**
     * Formatted state of every whitelisted unit (first render, live payload, JSON). Never throws.
     *
     * @return array{reachable: bool, units: list<array<string, mixed>>}
     */
    public function units(): array
    {
        $names = config('occ.systemd_units');
        if ($names === []) {
            return ['reachable' => true, 'units' => []];
        }

        try {
            $units = collect($this->agent->get('/units')['units'] ?? [])->keyBy('unit');
            $reachable = true;
        } catch (HostAgentUnavailableException) {
            $units = collect();
            $reachable = false;
        }

        // App whitelist order; a unit unknown to the agent (lists out of sync) is shown as unknown.
        return [
            'reachable' => $reachable,
            'units' => array_map(fn (string $name) => self::format($name, $units->get($name)), $names),
        ];
    }

    /** @throws HostAgentUnavailableException agent unreachable, unit refused or systemctl failure */
    public function action(string $unit, string $action): void
    {
        $this->agent->post('/units/'.rawurlencode($unit).'/'.$action);
    }

    /** @throws HostAgentUnavailableException */
    public function power(string $action): void
    {
        $this->agent->post('/power/'.$action);
    }

    /**
     * @param  ?array<string, mixed>  $unit  raw agent data (null = unknown)
     * @return array{unit: string, description: string, level: string, state: string, sub: string, enabled: string, since: string, sinceTitle: string, memory: string, can: array{start: bool, stop: bool, restart: bool}}
     */
    public static function format(string $name, ?array $unit): array
    {
        $found = $unit !== null && ($unit['load'] ?? null) !== 'not-found';
        $active = $found ? ($unit['active'] ?? null) : null;
        [$level, $state] = match (true) {
            $unit === null => ['neutral', 'Inconnu'],
            ! $found => ['neutral', 'Introuvable'],
            default => self::STATES[$active] ?? ['neutral', (string) $active],
        };
        $since = $found && $active === 'active' && is_int($unit['since'] ?? null)
            ? Carbon::createFromTimestamp($unit['since'], config('app.timezone'))
            : null;
        $running = in_array($active, ['active', 'activating', 'reloading'], true);

        return [
            'unit' => $name,
            'description' => $found ? (string) ($unit['description'] ?? '') : '',
            'level' => $level,
            'state' => $state,
            'sub' => $found ? (string) ($unit['sub'] ?? '') : '',
            'enabled' => $found ? (self::ENABLED[$unit['enabled'] ?? ''] ?? ($unit['enabled'] ?? '—')) : '—',
            'since' => $since ? MetricFormat::duration(max(0, now()->getTimestamp() - $since->getTimestamp())) : '—',
            'sinceTitle' => $since ? $since->locale('fr')->isoFormat('LLL') : '',
            'memory' => $found && is_int($unit['memory'] ?? null) ? MetricFormat::format($unit['memory'], 'B') : '—',
            'can' => [
                'start' => $found && in_array($active, ['inactive', 'failed'], true),
                'stop' => $found && $running,
                'restart' => $found && ($running || $active === 'failed'),
            ],
        ];
    }
}
