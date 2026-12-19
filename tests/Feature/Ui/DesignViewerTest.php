<?php

namespace Tests\Feature\Ui;

use App\Services\Designs\DesignCatalog;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DesignViewerTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();

        $this->dir = storage_path('framework/testing/designs');
        File::deleteDirectory($this->dir);
        File::ensureDirectoryExists("{$this->dir}/2026-01-02-old-idea");
        File::ensureDirectoryExists("{$this->dir}/2026-03-04-shell-ui");
        File::ensureDirectoryExists("{$this->dir}/not-a-proposal");
        File::put("{$this->dir}/2026-03-04-shell-ui/v1.blade.php", "{{-- Minimal slate --}}\n<p>Variant one</p>");
        File::put("{$this->dir}/2026-03-04-shell-ui/v10.blade.php", '<p>Variant ten</p>');
        File::put("{$this->dir}/2026-03-04-shell-ui/v2.blade.php", "{{-- Dense --}}\n<p>Variant two</p>");
        File::put("{$this->dir}/2026-03-04-shell-ui/notes.blade.php", 'ignored');

        $this->app->instance(DesignCatalog::class, new DesignCatalog($this->dir));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    public function test_index_lists_proposals_newest_first(): void
    {
        $this->get('/designs')
            ->assertOk()
            ->assertSeeInOrder(['Shell Ui', '4 mars 2026', '3 variantes', 'Old Idea', '0 variante'])
            ->assertDontSee('not-a-proposal');
    }

    public function test_proposal_shows_each_variant_in_three_frames(): void
    {
        $response = $this->get('/designs/2026-03-04-shell-ui')
            ->assertOk()
            ->assertSee('data-module="designs"', false)
            ->assertSeeInOrder(['Minimal slate', 'Dense', 'V10'])
            ->assertDontSee('notes');

        $this->assertSame(9, substr_count($response->getContent(), '<iframe'));
        foreach (['1440', '820', '390'] as $width) {
            $response->assertSee('data-width="'.$width.'"', false);
        }
        $response->assertSee(route('designs.variant', ['2026-03-04-shell-ui', 'v2']));
    }

    public function test_variant_renders_standalone(): void
    {
        $this->get('/designs/2026-03-04-shell-ui/v2')->assertOk()->assertSee('Variant two');
    }

    public function test_unknown_proposal_or_variant_returns_404(): void
    {
        $this->get('/designs/2026-09-09-missing')->assertNotFound();
        $this->get('/designs/2026-03-04-shell-ui/v3')->assertNotFound();
        $this->get('/designs/2026-03-04-shell-ui/notes')->assertNotFound();
        $this->get('/designs/not-a-proposal')->assertNotFound();
    }
}
