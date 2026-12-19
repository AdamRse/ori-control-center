<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Authenticates an unsaved user (no database needed) for pages behind the auth middleware. */
    protected function signIn(): static
    {
        return $this->actingAs(User::factory()->make(['id' => 1]));
    }
}
