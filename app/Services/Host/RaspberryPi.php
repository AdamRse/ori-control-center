<?php

namespace App\Services\Host;

use App\Services\Metrics\MetricFormat;
use Illuminate\Support\Facades\Cache;

/** "Raspberry Pi" card of the dashboard: host info (cached) + firmware power state (live). */
class RaspberryPi
{
    private const INFO_CACHE_KEY = 'occ.host.info';

    private const INFO_TTL = 3600;

    /** vcgencmd get_throttled bits 0-3 = now; the same flags shifted by 16 = occurred since boot. */
    private const FLAGS = [
        0 => 'Sous-tension',
        1 => 'Fréquence ARM plafonnée',
        2 => 'Processeur bridé',
        3 => 'Limite de température atteinte',
    ];

    public function __construct(private readonly HostAgentClient $agent) {}

    /**
     * First render: static info + current status.
     *
     * @return array{model: string, os: string, kernel: string, reachable: bool, temp: string, power: array, note: string}
     */
    public function card(): array
    {
        $info = $this->info();

        return [
            'model' => $info['model'] ?? 'Non disponible',
            'os' => $info['os'] ?? '—',
            'kernel' => $info['kernel'] ?? '—',
            ...$this->status(),
        ];
    }

    /**
     * Current firmware state, formatted (also pushed by occ:live). Never throws.
     *
     * @return array{reachable: bool, temp: string, power: array{level: string, label: string, now: string, past: string}, note: string}
     */
    public function status(): array
    {
        try {
            $status = $this->agent->get('/status');
            $reachable = true;
        } catch (HostAgentUnavailableException) {
            $status = [];
            $reachable = false;
        }

        $throttled = is_int($status['throttled'] ?? null) ? $status['throttled'] : null;
        $temp = is_numeric($status['temp'] ?? null) ? (float) $status['temp'] : null;

        return [
            'reachable' => $reachable,
            'temp' => $temp === null ? '—' : MetricFormat::format($temp, '°C'),
            'power' => self::power($throttled),
            'note' => match (true) {
                ! $reachable => 'Agent hôte injoignable.',
                $throttled === null => 'vcgencmd indisponible : pas un Raspberry Pi ?',
                default => '',
            },
        ];
    }

    /**
     * Decodes the get_throttled bit field: crit = a problem right now, warn = occurred since boot.
     *
     * @return array{level: string, label: string, now: string, past: string}
     */
    public static function power(?int $throttled): array
    {
        if ($throttled === null) {
            return ['level' => 'neutral', 'label' => 'Non disponible', 'now' => '', 'past' => ''];
        }

        $now = self::flags($throttled);
        $past = self::flags($throttled >> 16);

        return [
            'level' => $now ? 'crit' : ($past ? 'warn' : 'ok'),
            'label' => $now ? 'Problème en cours' : ($past ? 'Incident depuis le démarrage' : 'Normale'),
            'now' => implode(', ', $now),
            'past' => implode(', ', $past),
        ];
    }

    /** @return list<string> */
    private static function flags(int $bits): array
    {
        return array_values(array_filter(self::FLAGS, fn (int $bit) => ($bits >> $bit) & 1, ARRAY_FILTER_USE_KEY));
    }

    /** Model / OS / kernel: cached one hour, failures are not cached. */
    private function info(): ?array
    {
        if ($info = Cache::get(self::INFO_CACHE_KEY)) {
            return $info;
        }

        try {
            $info = $this->agent->get('/info');
        } catch (HostAgentUnavailableException) {
            return null;
        }

        Cache::put(self::INFO_CACHE_KEY, $info, self::INFO_TTL);

        return $info;
    }
}
