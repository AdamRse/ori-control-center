<?php

namespace Tests\Feature\Services;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ServicesPageTest extends TestCase
{
    private const NGINX = ['unit' => 'nginx', 'description' => 'Web server', 'load' => 'loaded', 'active' => 'active',
        'sub' => 'running', 'enabled' => 'enabled', 'since' => 1_800_000_000, 'memory' => 1024];

    protected function setUp(): void
    {
        parent::setUp();

        config(['occ.systemd_units' => ['nginx'], 'occ.host_agent.token' => 'secret']);
    }

    public function test_page_renders_the_whitelisted_units(): void
    {
        Http::fake(['host-agent/units' => Http::response(['units' => [self::NGINX]])]);

        $this->signIn()->get('/services')
            ->assertOk()
            ->assertSee('data-module="services"', false)
            ->assertSee('x-data="servicesList(', false)
            ->assertViewHas('units', fn (array $units) => $units[0]['description'] === 'Web server' && $units[0]['can']['restart'])
            ->assertSee('Redémarrer');
    }

    public function test_page_handles_an_unreachable_agent(): void
    {
        Http::fake(['host-agent/*' => Http::failedConnection()]);

        $this->signIn()->get('/services')->assertOk()->assertSee('Agent hôte injoignable')
            ->assertViewHas('reachable', false)
            ->assertViewHas('units', fn (array $units) => $units[0]['state'] === 'Inconnu');
    }

    public function test_page_explains_an_empty_whitelist(): void
    {
        config(['occ.systemd_units' => []]);

        $this->signIn()->get('/services')->assertOk()->assertSee('OCC_SYSTEMD_UNITS');
    }

    public function test_units_endpoint_returns_the_current_state(): void
    {
        Http::fake(['host-agent/units' => Http::response(['units' => [self::NGINX]])]);

        $this->signIn()->getJson('/services/units')
            ->assertOk()
            ->assertJsonPath('reachable', true)
            ->assertJsonPath('units.0.state', 'Actif');
    }

    public function test_action_is_sent_to_the_agent_and_returns_the_fresh_state(): void
    {
        Http::fake([
            'host-agent/units/nginx/restart' => Http::response(['unit' => 'nginx', 'action' => 'restart'], 202),
            'host-agent/units' => Http::response(['units' => [[...self::NGINX, 'active' => 'activating']]]),
        ]);

        $this->signIn()->postJson('/services/nginx/restart')
            ->assertStatus(202)
            ->assertJsonPath('message', 'Redémarrage de nginx demandé.')
            ->assertJsonPath('units.0.state', 'Démarrage…');

        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && str_ends_with($request->url(), '/units/nginx/restart')
            && $request->hasHeader('Authorization', 'Bearer secret'));
    }

    public function test_unit_outside_the_whitelist_or_unknown_action_is_rejected(): void
    {
        Http::fake();

        $this->signIn()->postJson('/services/ssh/stop')->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->signIn()->postJson('/services/nginx/mask')->assertUnprocessable()->assertJsonValidationErrors('action');
        Http::assertNothingSent();
    }

    public function test_agent_failure_is_reported(): void
    {
        Http::fake(['host-agent/*' => Http::response(['error' => 'systemctl failed'], 502)]);

        $this->signIn()->postJson('/services/nginx/stop')->assertStatus(503)->assertJsonPath('message', fn (string $m) => str_starts_with($m, 'Échec'));
    }

    public function test_guests_cannot_act(): void
    {
        Http::fake();

        $this->postJson('/services/nginx/stop')->assertUnauthorized();
        $this->getJson('/services/units')->assertUnauthorized();
        Http::assertNothingSent();
    }
}
