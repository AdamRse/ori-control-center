<?php

namespace App\Console\Commands;

use App\Events\DockerUpdated;
use App\Events\MetricsUpdated;
use App\Events\ServicesUpdated;
use App\Services\Docker\Docker;
use App\Services\Host\Systemd;
use App\Services\Live\ReverbChannels;
use App\Services\Metrics\Dashboard;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * Live loop (dedicated "live" container): every occ.live.interval seconds, for each live channel (dashboard metrics,
 * systemd units, Docker containers) with a subscriber, reads the current values and broadcasts them.
 * Nobody watching → one local Reverb request per channel and tick.
 */
class OccLive extends Command
{
    protected $signature = 'occ:live {--once : Run a single tick and exit}';

    protected $description = 'Broadcast live dashboard metrics over Reverb while someone is watching';

    /** Above this, exit cleanly and let Docker restart the container (guards against slow leaks). */
    private const MEMORY_LIMIT = 48 * 1024 * 1024;

    private bool $running = true;

    /** @var array<string, bool> Failing sources: only state changes are logged, not every tick. */
    private array $failing = [];

    public function handle(Dashboard $dashboard, Systemd $systemd, Docker $docker, ReverbChannels $channels): int
    {
        $interval = (float) config('occ.live.interval');
        // Constants only exist with pcntl: resolved lazily by trap() when signals are available.
        $this->trap(fn () => [SIGTERM, SIGINT], fn () => $this->running = false);

        do {
            $started = microtime(true);
            $this->tickMetrics($dashboard, $channels);
            $this->tickServices($systemd, $channels);
            $this->tickDocker($docker, $channels);

            if ($this->option('once')) {
                break;
            }

            if (memory_get_usage(true) > self::MEMORY_LIMIT) {
                Log::notice('occ:live: memory limit reached, exiting (restarted by Docker).');
                break;
            }

            $wait = $interval - (microtime(true) - $started);
            if ($wait > 0 && $this->running) {
                Sleep::usleep((int) ($wait * 1_000_000)); // Interrupted by SIGTERM.
            }
        } while ($this->running);

        return self::SUCCESS;
    }

    private function tickMetrics(Dashboard $dashboard, ReverbChannels $channels): void
    {
        if (! $this->attempt('Reverb', fn () => $channels->occupied('private-'.MetricsUpdated::CHANNEL))) {
            return;
        }

        $payload = $dashboard->live();
        $this->track('VictoriaMetrics', $payload['available'], 'unavailable');

        $this->attempt('broadcast', function () use ($payload) {
            event(new MetricsUpdated($payload));

            return true;
        });
    }

    /** Agent failures are not logged here: the page shows "Agent hôte injoignable" (payload reachable = false). */
    private function tickServices(Systemd $systemd, ReverbChannels $channels): void
    {
        if (! $this->attempt('Reverb', fn () => $channels->occupied('private-'.ServicesUpdated::CHANNEL))) {
            return;
        }

        $payload = $systemd->units();

        $this->attempt('broadcast', function () use ($payload) {
            event(new ServicesUpdated($payload));

            return true;
        });
    }

    /** ~2 s (stats sampled by Docker, in parallel). Proxy failures: shown on the page (payload reachable = false). */
    private function tickDocker(Docker $docker, ReverbChannels $channels): void
    {
        if (! $this->attempt('Reverb', fn () => $channels->occupied('private-'.DockerUpdated::CHANNEL))) {
            return;
        }

        $payload = $docker->containers();

        $this->attempt('broadcast', function () use ($payload) {
            event(new DockerUpdated($payload));

            return true;
        });
    }

    /** Runs a step; an exception is logged once (until the source recovers) and counts as false. */
    private function attempt(string $source, Closure $callback): mixed
    {
        try {
            $result = $callback();
            $this->track($source, true);

            return $result;
        } catch (Throwable $e) {
            $this->track($source, false, $e->getMessage());

            return false;
        }
    }

    private function track(string $source, bool $ok, string $error = ''): void
    {
        $wasFailing = $this->failing[$source] ?? false;

        if (! $ok && ! $wasFailing) {
            Log::warning("occ:live: {$source} failed: {$error}");
        } elseif ($ok && $wasFailing) {
            Log::info("occ:live: {$source} recovered.");
        }

        $this->failing[$source] = ! $ok;
    }
}
