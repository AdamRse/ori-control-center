<?php

namespace Tests\Feature\Ui;

use Tests\TestCase;

class ComponentsTest extends TestCase
{
    public function test_card_renders_title_actions_and_body(): void
    {
        $this->blade('<x-card title="CPU" class="lg:col-span-2"><x-slot:actions><span>24 h</span></x-slot:actions><p>Corps</p></x-card>')
            ->assertSeeInOrder(['<section', 'lg:col-span-2', 'CPU', '24 h', 'Corps'], false);
    }

    public function test_card_without_title_has_no_header(): void
    {
        $this->blade('<x-card>Corps</x-card>')->assertDontSee('<h2', false)->assertSee('Corps');
    }

    public function test_stat_renders_value_unit_level_and_clamped_gauge(): void
    {
        $this->blade('<x-stat label="Disque /" value="87" unit="%" level="crit" :percent="87" />')
            ->assertSee('data-level="crit"', false)
            ->assertSee('stroke-dasharray="87 100"', false)
            ->assertSee('text-rose-500', false)
            ->assertSeeInOrder(['87', '%', 'Disque /']);

        $this->blade('<x-stat label="X" value="1" :percent="150" />')->assertSee('stroke-dasharray="100 100"', false);
    }

    public function test_stat_without_percent_has_empty_gauge_and_unknown_level_falls_back_to_ok(): void
    {
        $this->blade('<x-stat label="Charge" value="0,42" level="weird" />')
            ->assertSee('data-level="ok"', false)
            ->assertSee('<svg', false)
            ->assertDontSee('stroke-dasharray', false);
    }

    public function test_badge_levels(): void
    {
        $this->blade('<x-badge level="warn">Élevé</x-badge>')->assertSee('text-amber-700', false)->assertSee('Élevé');
        $this->blade('<x-badge>Inconnu</x-badge>')->assertSee('text-slate-700', false);
    }

    public function test_button_renders_button_or_link(): void
    {
        $this->blade('<x-button variant="danger" type="submit">Arrêter</x-button>')
            ->assertSee('<button type="submit"', false)
            ->assertSee('bg-rose-500', false);

        $this->blade('<x-button href="/docker" variant="secondary">Docker</x-button>')
            ->assertSee('<a href="/docker"', false)
            ->assertDontSee('<button', false);
    }

    public function test_modal_confirm_renders_trigger_dialog_and_actions(): void
    {
        $this->blade('<x-modal-confirm title="Redémarrer le Pi ?" confirm="Redémarrer" danger submit><x-slot:trigger><button>Ouvrir</button></x-slot:trigger>
            Le Pi sera indisponible.</x-modal-confirm>')
            ->assertSee('x-data="confirmModal"', false)
            ->assertSee('data-submit', false)
            ->assertSee('x-teleport="body"', false)
            ->assertSee('role="dialog"', false)
            ->assertSeeInOrder(['Ouvrir', 'Redémarrer le Pi ?', 'Le Pi sera indisponible.', 'Annuler', 'bg-rose-500', 'Redémarrer'], false);
    }
}
