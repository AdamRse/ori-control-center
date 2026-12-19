<?php

namespace Tests\Feature\Ui;

use Illuminate\View\ViewException;
use Tests\TestCase;

class IconTest extends TestCase
{
    public function test_icon_renders_inline_svg_with_attributes(): void
    {
        $this->blade('<x-icon name="bell" class="size-5" />')
            ->assertSee('<svg', false)
            ->assertSee('aria-hidden="true"', false)
            ->assertSee('class="shrink-0 size-5"', false);
    }

    public function test_unknown_icon_fails_loudly(): void
    {
        $this->expectException(ViewException::class);

        $this->blade('<x-icon name="nope" />');
    }
}
