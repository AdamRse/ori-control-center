<?php

namespace Tests\Feature\Prod;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_scheme', fn (Request $request) => $request->getScheme().'|'.url('/'));
    }

    public function test_forwarded_proto_from_local_nginx_is_trusted(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/_scheme', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'occ.example.test', 'X-Forwarded-Port' => '443'])
            ->assertSee('https|https://occ.example.test', false);
    }

    public function test_forwarded_headers_from_other_addresses_are_ignored(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->get('/_scheme', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'evil.test'])
            ->assertSee('http|http://localhost', false);
    }
}
