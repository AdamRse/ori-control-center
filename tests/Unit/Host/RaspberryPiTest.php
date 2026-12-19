<?php

namespace Tests\Unit\Host;

use App\Services\Host\HostAgentClient;
use App\Services\Host\HostAgentUnavailableException;
use App\Services\Host\RaspberryPi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RaspberryPiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['occ.host_agent.token' => 'secret']);
    }

    private function fakeAgent(array $status = ['throttled' => 0, 'temp' => 48.3], array $info = []): void
    {
        Http::fake([
            'host-agent/status' => Http::response($status),
            'host-agent/info' => Http::response($info + ['model' => 'Raspberry Pi 5 Model B Rev 1.0', 'os' => 'Debian GNU/Linux 12 (bookworm)', 'kernel' => '6.6.51+rpt-rpi-2712', 'arch' => 'aarch64']),
        ]);
    }

    public function test_client_sends_the_token_and_decodes_json(): void
    {
        $this->fakeAgent();

        $this->assertSame(['throttled' => 0, 'temp' => 48.3], app(HostAgentClient::class)->get('/status'));
        Http::assertSent(fn (Request $request) => $request->url() === 'http://host-agent/status' && $request->hasHeader('Authorization', 'Bearer secret'));
    }

    public function test_client_errors_become_unavailable_exceptions(): void
    {
        Http::fake(['host-agent/status' => Http::response(['error' => 'unauthorized'], 401), 'host-agent/info' => fn () => throw new ConnectionException('No such file')]);

        foreach (['/status', '/info'] as $path) {
            try {
                app(HostAgentClient::class)->get($path);
                $this->fail("{$path} should fail");
            } catch (HostAgentUnavailableException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_client_without_token_does_not_send_any_request(): void
    {
        config(['occ.host_agent.token' => '']);
        Http::fake();

        $this->expectException(HostAgentUnavailableException::class);

        try {
            app(HostAgentClient::class)->get('/status');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_power_flags_are_decoded_in_french(): void
    {
        $this->assertSame(['level' => 'ok', 'label' => 'Normale', 'now' => '', 'past' => ''], RaspberryPi::power(0));
        $this->assertSame(['level' => 'warn', 'label' => 'Incident depuis le démarrage', 'now' => '', 'past' => 'Sous-tension, Processeur bridé'], RaspberryPi::power(0x50000));
        $this->assertSame(['level' => 'crit', 'label' => 'Problème en cours', 'now' => 'Sous-tension, Limite de température atteinte', 'past' => 'Sous-tension'], RaspberryPi::power(0x10009));
        $this->assertSame('neutral', RaspberryPi::power(null)['level']);
    }

    public function test_card_combines_cached_info_and_current_status(): void
    {
        $this->fakeAgent(['throttled' => 0x50005, 'temp' => 61.2]);

        $card = app(RaspberryPi::class)->card();
        app(RaspberryPi::class)->card();

        $this->assertSame('Raspberry Pi 5 Model B Rev 1.0', $card['model']);
        $this->assertSame('6.6.51+rpt-rpi-2712', $card['kernel']);
        $this->assertSame("61,2\u{00A0}°C", $card['temp']);
        $this->assertSame('crit', $card['power']['level']);
        $this->assertSame('', $card['note']);
        Http::assertSentCount(3); // info once (cached), status twice.
    }

    public function test_non_raspberry_host_is_reported_as_unavailable(): void
    {
        $this->fakeAgent(['throttled' => null, 'temp' => null], ['model' => null]);

        $card = app(RaspberryPi::class)->card();

        $this->assertSame('Non disponible', $card['model']);
        $this->assertSame('—', $card['temp']);
        $this->assertSame('neutral', $card['power']['level']);
        $this->assertStringContainsString('pas un Raspberry Pi', $card['note']);
    }

    public function test_unreachable_agent_is_not_cached(): void
    {
        Http::fake([
            'host-agent/info' => Http::sequence()->push('', 500)->push(['model' => 'Raspberry Pi 5 Model B Rev 1.0']),
            'host-agent/status' => Http::sequence()->push('', 500)->push(['throttled' => 0, 'temp' => 40]),
        ]);

        $card = app(RaspberryPi::class)->card();

        $this->assertFalse($card['reachable']);
        $this->assertSame('Non disponible', $card['model']);
        $this->assertSame('Agent hôte injoignable.', $card['note']);
        $this->assertSame('Raspberry Pi 5 Model B Rev 1.0', app(RaspberryPi::class)->card()['model']);
    }
}
