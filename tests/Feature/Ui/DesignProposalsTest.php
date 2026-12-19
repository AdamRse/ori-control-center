<?php

namespace Tests\Feature\Ui;

use App\Services\Designs\DesignCatalog;
use Tests\TestCase;

/** Real proposals of resources/views/designs: each has >= 6 variants that render without backend. */
class DesignProposalsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();
    }

    public function test_every_proposal_has_at_least_six_rendering_variants(): void
    {
        $proposals = app(DesignCatalog::class)->proposals();

        $this->assertNotEmpty($proposals);

        foreach ($proposals as $proposal) {
            $this->assertGreaterThanOrEqual(6, $proposal['variants']->count(), $proposal['id']);

            foreach ($proposal['variants'] as $variant) {
                $this->get(route('designs.variant', [$proposal['id'], $variant['id']]))->assertOk();
            }
        }
    }
}
