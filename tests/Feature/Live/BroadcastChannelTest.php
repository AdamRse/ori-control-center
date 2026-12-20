<?php

namespace Tests\Feature\Live;

use Tests\TestCase;

class BroadcastChannelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests run with the null broadcaster: switch to Reverb (no network for auth) and register the channels on it.
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test',
        ]);
        require base_path('routes/channels.php');
    }

    public function test_signed_in_user_can_subscribe_to_metrics_channel(): void
    {
        $response = $this->signIn()
            ->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-metrics'])
            ->assertOk();

        $signature = hash_hmac('sha256', '1234.5678:private-metrics', 'test-secret');
        $this->assertSame("test-key:{$signature}", $response->json('auth'));
    }

    public function test_signed_in_user_can_subscribe_to_services_channel(): void
    {
        $this->signIn()
            ->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-services'])
            ->assertOk();
    }

    public function test_signed_in_user_can_subscribe_to_docker_channel(): void
    {
        $this->signIn()
            ->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-docker'])
            ->assertOk();
    }

    public function test_guest_cannot_subscribe_to_metrics_channel(): void
    {
        $this->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-metrics'])
            ->assertForbidden();
    }

    public function test_unknown_channel_is_refused(): void
    {
        $this->signIn()
            ->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-other'])
            ->assertForbidden();
    }

    public function test_app_pages_expose_live_config(): void
    {
        config(['occ.live.client_port' => '8080', 'occ.live.hidden_timeout' => 60]);

        $this->signIn()->get('/reglages')
            ->assertSee('x-data="liveStatus"', false)
            ->assertSee('<meta name="occ-live" content="'.e(json_encode(['key' => 'test-key', 'port' => '8080', 'hiddenTimeout' => 60])).'">', false);
    }

    public function test_guest_pages_do_not_expose_live_config(): void
    {
        $this->get('/login')->assertDontSee('occ-live');
    }
}
