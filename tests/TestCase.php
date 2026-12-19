<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // External services (VictoriaMetrics…) must always be faked.
        Http::preventStrayRequests();
    }

    /** Authenticates an unsaved user (no database needed) for pages behind the auth middleware. */
    protected function signIn(): static
    {
        return $this->actingAs(User::factory()->make(['id' => 1]));
    }
}
