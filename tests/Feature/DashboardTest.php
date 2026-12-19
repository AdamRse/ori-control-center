<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['occ.metrics.url' => 'http://vm.test:8428']);
        $this->signIn();
    }

    private function fakeSnapshot(array $values): void
    {
        $result = [];
        foreach ($values as $key => $value) {
            foreach ((array) $value as $mount => $v) {
                $result[] = ['metric' => ['occ_metric' => $key] + (is_array($value) ? ['mountpoint' => $mount] : []), 'value' => [1, (string) $v]];
            }
        }

        Http::fake(['vm.test:8428/api/v1/query' => Http::response(['status' => 'success', 'data' => ['resultType' => 'vector', 'result' => $result]])]);
    }

    public function test_tiles_show_current_values_with_levels(): void
    {
        $this->fakeSnapshot([
            'cpu_temp' => 52.34, 'cpu' => 92, 'memory' => 78, 'memory_used' => 3.1 * 1024 ** 3, 'memory_total' => 4 * 1024 ** 3,
            'disk_usage' => ['/' => 87, '/boot/firmware' => 14], 'net_rx' => 1.24 * 1024 ** 2, 'net_tx' => 182 * 1024,
            'load1' => 0.42, 'load5' => 0.38, 'load15' => 0.35, 'uptime' => 12 * 86400 + 4 * 3600,
        ]);

        $response = $this->get('/')->assertOk();
        $this->assertMatchesRegularExpression('/data-unavailable role="alert"\s+hidden/', $response->getContent());

        $response->assertSee('data-system="uptime"', false)
            ->assertSee('data-mount="/boot/firmware" data-level="ok"', false)
            ->assertSeeInOrder(['Température CPU', '52,3', '°C', 'seuils 70 / 80'], false)
            ->assertSee('data-metric="cpu" data-level="crit"', false)
            ->assertSee('data-metric="memory" data-level="ok"', false)
            ->assertSee('data-metric="disk_usage" data-level="warn"', false)
            ->assertSeeInOrder(['Mémoire', '78', '3,10 / 4,00', 'Go'], false)
            ->assertSee('non configuré')
            ->assertSeeInOrder(['Réseau ↓', '1,24', 'Mo/s', '↑ 182'], false)
            ->assertSeeInOrder(['En ligne depuis', '12', 'j 4', 'h', '0,42 · 0,38 · 0,35'], false)
            ->assertSeeInOrder(['Stockage', '/', '87', '/boot/firmware', '14'], false);
    }

    public function test_page_still_renders_when_metrics_are_unavailable(): void
    {
        Http::fake(['*' => Http::response('', 503)]);

        $response = $this->get('/')->assertOk();
        $this->assertDoesNotMatchRegularExpression('/data-unavailable role="alert"\s+hidden/', $response->getContent());

        $response->assertSee('Métriques indisponibles')
            ->assertSee('data-metric="cpu" data-level="ok"', false)
            ->assertSee('—')
            ->assertDontSee('non configuré');
    }

    public function test_thresholds_can_be_changed_in_config(): void
    {
        config(['occ.thresholds.cpu' => [10.0, 20.0]]);
        $this->fakeSnapshot(['cpu' => 15]);

        $this->get('/')->assertSee('data-metric="cpu" data-level="warn"', false);
    }

    public function test_history_chart_receives_tabs_and_periods(): void
    {
        $this->fakeSnapshot([]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Processeur', 'Mémoire', 'Réseau', 'Disque (I/O)'])
            ->assertSeeInOrder(['1 h', '6 h', '24 h', '7 j', '30 j', '1 an'])
            ->assertSee('&quot;metric&quot;:&quot;cpu_temp&quot;', false);
    }

    public function test_raspberry_pi_card_shows_host_info_and_power_state(): void
    {
        config(['occ.host_agent.token' => 'secret']);
        Http::fake([
            'host-agent/info' => Http::response(['model' => 'Raspberry Pi 4 Model B Rev 1.5', 'os' => 'Debian GNU/Linux 12 (bookworm)', 'kernel' => '6.6.51+rpt-rpi-v8', 'arch' => 'aarch64']),
            'host-agent/status' => Http::response(['throttled' => 0x50000, 'temp' => 55.5]),
        ]);
        $this->fakeSnapshot([]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Raspberry Pi', 'Raspberry Pi 4 Model B Rev 1.5', 'Debian GNU/Linux 12 (bookworm)', '6.6.51+rpt-rpi-v8', '55,5'], false)
            ->assertSee('data-pi-power data-level="warn"', false)
            ->assertSee('Incident depuis le démarrage')
            ->assertSee('Sous-tension, Processeur bridé');
    }

    public function test_raspberry_pi_card_without_agent(): void
    {
        $this->fakeSnapshot([]);

        $this->get('/')->assertOk()
            ->assertSee('data-pi-power data-level="neutral"', false)
            ->assertSee('Agent hôte injoignable.');
    }
}
