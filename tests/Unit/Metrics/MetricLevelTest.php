<?php

namespace Tests\Unit\Metrics;

use App\Services\Metrics\Metric;
use Tests\TestCase;

class MetricLevelTest extends TestCase
{
    public function test_levels_follow_the_configured_thresholds(): void
    {
        config(['occ.thresholds.cpu' => [75.0, 90.0]]);

        $this->assertSame('ok', Metric::Cpu->level(74.9));
        $this->assertSame('warn', Metric::Cpu->level(75));
        $this->assertSame('crit', Metric::Cpu->level(90));
        $this->assertSame('ok', Metric::Cpu->level(null));
    }

    public function test_metrics_without_thresholds_are_always_ok(): void
    {
        $this->assertSame('ok', Metric::NetRx->level(1e12));
    }

    public function test_default_thresholds_are_parsed_from_warn_crit_pairs(): void
    {
        $this->assertSame([70.0, 80.0], config('occ.thresholds.cpu_temp'));
        $this->assertSame([80.0, 90.0], config('occ.thresholds.disk_usage'));
    }
}
