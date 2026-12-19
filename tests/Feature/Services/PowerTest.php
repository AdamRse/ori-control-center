<?php

namespace Tests\Feature\Services;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PowerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['occ.host_agent.token' => 'secret']);
    }

    public function test_header_offers_power_actions(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->signIn()->get('/docker')
            ->assertSee('x-data="powerMenu(', false)
            ->assertSee('Je confirme vouloir');
    }

    public function test_reboot_requires_the_confirmation_box(): void
    {
        Http::fake();

        $this->signIn()->postJson('/power/reboot')->assertUnprocessable()->assertJsonPath('message', 'Cochez la case de confirmation.');
        $this->signIn()->postJson('/power/reboot', ['confirmed' => false])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_confirmed_reboot_and_poweroff_reach_the_agent(): void
    {
        Http::fake(['host-agent/power/*' => Http::response(['action' => 'x'], 202)]);

        $this->signIn()->postJson('/power/reboot', ['confirmed' => true])->assertStatus(202)->assertJsonPath('message', fn (string $m) => str_starts_with($m, 'Redémarrage en cours'));
        $this->signIn()->postJson('/power/poweroff', ['confirmed' => true])->assertStatus(202)->assertJsonPath('message', fn (string $m) => str_starts_with($m, 'Arrêt en cours'));

        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && str_ends_with($request->url(), '/power/reboot'));
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/power/poweroff'));
    }

    public function test_unknown_action_is_rejected(): void
    {
        Http::fake();

        $this->signIn()->postJson('/power/halt', ['confirmed' => true])->assertUnprocessable()->assertJsonValidationErrors('action');
        Http::assertNothingSent();
    }

    public function test_agent_failure_is_reported(): void
    {
        Http::fake(['host-agent/*' => Http::failedConnection()]);

        $this->signIn()->postJson('/power/reboot', ['confirmed' => true])->assertStatus(503);
    }

    public function test_guests_cannot_reboot(): void
    {
        Http::fake();

        $this->postJson('/power/reboot', ['confirmed' => true])->assertUnauthorized();
        Http::assertNothingSent();
    }
}
