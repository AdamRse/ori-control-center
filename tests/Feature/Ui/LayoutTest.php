<?php

namespace Tests\Feature\Ui;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    public static function pages(): array
    {
        return [
            'dashboard' => ['/', 'Tableau de bord'],
            'docker' => ['/docker', 'Docker'],
            'services' => ['/services', 'Services'],
            'alerts' => ['/alertes', 'Alertes'],
            'settings' => ['/reglages', 'Réglages'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_renders_in_app_layout_with_active_menu_entry(string $uri, string $title): void
    {
        $response = $this->get($uri)->assertOk();

        $response->assertSee("<title>{$title} · Ori Control Center</title>", false)
            ->assertSee('<h1 class="text-2xl font-semibold">'.e($title).'</h1>', false)
            ->assertSee('x-data="appShell"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '#href="'.preg_quote(url($uri), '#').'" title="'.preg_quote(e($title), '#').'"\s+aria-current="page"#',
            $response->getContent(),
        );
    }

    public function test_layout_shows_every_menu_entry(): void
    {
        $this->get('/')->assertSeeInOrder(['Tableau de bord', 'Docker', 'Services', 'Alertes', 'Réglages']);
    }

    public function test_header_shows_configured_hostname_and_theme_controls(): void
    {
        config(['occ.hostname' => 'ori-pi']);

        $this->get('/')
            ->assertSee('ori-pi')
            ->assertSee('x-data="themeSwitcher"', false)
            ->assertSee("localStorage.getItem('occ-theme')", false);
    }

    public function test_logout_button_only_appears_once_the_route_exists(): void
    {
        $this->get('/')->assertDontSee('Déconnexion');

        Route::post('/logout', fn () => null)->name('logout');
        Route::getRoutes()->refreshNameLookups();

        $this->get('/')->assertSee('Déconnexion')->assertSee('action="'.url('/logout').'"', false);
    }

    public function test_dashboard_shows_placeholder_tiles_and_cards(): void
    {
        $response = $this->get('/')->assertOk()
            ->assertSeeInOrder(['Température CPU', 'CPU', 'Mémoire', 'Disque /', 'Réseau ↓', 'Charge 1 min', 'Historique', 'Conteneurs']);

        $this->assertSame(6, substr_count($response->getContent(), 'data-level="ok"'));
    }

    public function test_menu_pages_show_an_empty_state(): void
    {
        $this->get('/docker')->assertSee('arrivent prochainement');
    }
}
