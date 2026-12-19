<?php

namespace Tests\Feature\Ui;

use Tests\TestCase;

class ThemeTest extends TestCase
{
    public function test_anti_flash_script_reads_stored_theme_and_system_preference(): void
    {
        $html = view('partials.theme-init')->render();

        $this->assertStringContainsString("localStorage.getItem('occ-theme')", $html);
        $this->assertStringContainsString('prefers-color-scheme: dark', $html);
    }

    public function test_theme_switcher_offers_light_dark_and_system(): void
    {
        $this->blade('<x-theme-switcher />')
            ->assertSee('x-data="themeSwitcher"', false)
            ->assertSee("set('light')", false)
            ->assertSee("set('dark')", false)
            ->assertSee("set('system')", false)
            ->assertSee('Thème système');
    }
}
