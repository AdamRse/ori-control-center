<?php

namespace Tests\Unit\Host;

use App\Services\Host\Systemd;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SystemdTest extends TestCase
{
    private const RUNNING = ['unit' => 'nginx', 'description' => 'Web server', 'load' => 'loaded', 'active' => 'active',
        'sub' => 'running', 'enabled' => 'enabled', 'since' => 1_800_000_000, 'memory' => 7_340_032];

    public function test_running_unit_is_formatted_in_french(): void
    {
        $this->travelTo(now()->setTimestamp(1_800_000_000 + 3 * 86400 + 4 * 3600));

        $unit = Systemd::format('nginx', self::RUNNING);

        $this->assertSame(['ok', 'Actif', 'running', 'Au démarrage', '7,00 Mo'], [$unit['level'], $unit['state'], $unit['sub'], $unit['enabled'], str_replace("\u{00A0}", ' ', $unit['memory'])]);
        $this->assertSame("3\u{00A0}j 4\u{00A0}h", $unit['since']);
        $this->assertStringContainsString('2027', $unit['sinceTitle']);
        $this->assertSame(['start' => false, 'stop' => true, 'restart' => true], $unit['can']);
    }

    public function test_failed_unit_can_be_started_or_restarted(): void
    {
        $unit = Systemd::format('nginx', [...self::RUNNING, 'active' => 'failed', 'sub' => 'failed', 'enabled' => 'disabled', 'memory' => null]);

        $this->assertSame(['crit', 'En échec', 'Manuel', '—', '—'], [$unit['level'], $unit['state'], $unit['enabled'], $unit['since'], $unit['memory']]);
        $this->assertSame(['start' => true, 'stop' => false, 'restart' => true], $unit['can']);
    }

    public function test_transitional_and_inactive_states(): void
    {
        $this->assertSame(['warn', 'Démarrage…'], array_values(array_intersect_key(Systemd::format('a', [...self::RUNNING, 'active' => 'activating']), ['level' => 0, 'state' => 0])));
        $inactive = Systemd::format('a', [...self::RUNNING, 'active' => 'inactive', 'since' => null]);
        $this->assertSame(['neutral', 'Arrêté', ['start' => true, 'stop' => false, 'restart' => false]], [$inactive['level'], $inactive['state'], $inactive['can']]);
    }

    public function test_missing_or_unknown_units_have_no_action(): void
    {
        $missing = Systemd::format('ssh', ['unit' => 'ssh', 'description' => 'ssh.service', 'load' => 'not-found', 'active' => 'inactive', 'sub' => 'dead', 'enabled' => null, 'since' => null, 'memory' => null]);
        $unknown = Systemd::format('ssh', null);

        $this->assertSame(['Introuvable', ''], [$missing['state'], $missing['description']]);
        $this->assertSame('Inconnu', $unknown['state']);
        $this->assertSame(['start' => false, 'stop' => false, 'restart' => false], $missing['can']);
        $this->assertSame(['start' => false, 'stop' => false, 'restart' => false], $unknown['can']);
    }

    public function test_units_follow_the_app_whitelist_and_survive_an_unreachable_agent(): void
    {
        config(['occ.systemd_units' => ['nginx', 'mysql'], 'occ.host_agent.token' => 'secret']);
        Http::fake(['host-agent/units' => Http::response(['units' => [self::RUNNING]])]);

        $state = app(Systemd::class)->units();
        $this->assertTrue($state['reachable']);
        $this->assertSame(['nginx', 'mysql'], array_column($state['units'], 'unit'));
        $this->assertSame(['Actif', 'Inconnu'], array_column($state['units'], 'state'));

        config(['occ.host_agent.token' => '']);
        $state = app(Systemd::class)->units();
        $this->assertFalse($state['reachable']);
        $this->assertSame(['Inconnu', 'Inconnu'], array_column($state['units'], 'state'));
    }

    public function test_empty_whitelist_sends_nothing(): void
    {
        config(['occ.systemd_units' => [], 'occ.host_agent.token' => 'secret']);
        Http::fake();

        $this->assertSame(['reachable' => true, 'units' => []], app(Systemd::class)->units());
        Http::assertNothingSent();
    }
}
