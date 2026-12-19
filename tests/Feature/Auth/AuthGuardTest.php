<?php

namespace Tests\Feature\Auth;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthGuardTest extends TestCase
{
    public static function protectedPages(): array
    {
        return [
            'dashboard' => ['/'],
            'docker' => ['/docker'],
            'services' => ['/services'],
            'alerts' => ['/alertes'],
            'settings' => ['/reglages'],
            'designs' => ['/designs'],
            'design proposal' => ['/designs/2026-12-19-shell-glass'],
            'design variant' => ['/designs/2026-12-19-shell-glass/v5'],
        ];
    }

    #[DataProvider('protectedPages')]
    public function test_guests_are_redirected_to_login(string $uri): void
    {
        $this->get($uri)->assertRedirect('/login');
    }

    public function test_guests_cannot_log_out(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_health_check_stays_public(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_there_is_no_registration_route(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
