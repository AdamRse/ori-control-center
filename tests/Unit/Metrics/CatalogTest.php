<?php

namespace Tests\Unit\Metrics;

use App\Services\Metrics\Metric;
use App\Services\Metrics\Period;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CatalogTest extends TestCase
{
    public static function metrics(): array
    {
        return array_map(fn (Metric $m) => [$m], Metric::cases());
    }

    #[DataProvider('metrics')]
    public function test_every_metric_is_fully_described(Metric $metric): void
    {
        $this->assertNotSame('', $metric->label());
        $this->assertIsString($metric->unit());

        $query = $metric->query(300);
        $this->assertStringNotContainsString('{w}', $query);
        $this->assertSame(substr_count($query, '('), substr_count($query, ')'), 'Unbalanced parentheses');
    }

    public function test_windowed_metrics_use_the_given_window(): void
    {
        $this->assertStringContainsString('[120s]', Metric::Cpu->query(120));
        $this->assertStringContainsString('[120s]', Metric::Memory->query(120));
    }

    public function test_only_disk_usage_is_grouped(): void
    {
        $grouped = array_filter(Metric::cases(), fn (Metric $m) => $m->groupBy() !== null);

        $this->assertSame([Metric::DiskUsage], array_values($grouped));
        $this->assertSame('mountpoint', Metric::DiskUsage->groupBy());
    }

    public function test_cpu_temperature_covers_pi_and_x86(): void
    {
        $query = Metric::CpuTemp->query(60);

        foreach (['cpu-thermal', 'x86_pkg_temp', 'coretemp', 'k10temp'] as $sensor) {
            $this->assertStringContainsString($sensor, $query);
        }
    }

    public function test_periods_keep_a_bounded_number_of_points(): void
    {
        foreach (Period::cases() as $period) {
            $points = $period->seconds() / $period->step();

            $this->assertGreaterThanOrEqual(200, $points, $period->value);
            $this->assertLessThanOrEqual(400, $points, $period->value);
            $this->assertNotSame('', $period->label());
        }
    }

    public function test_hour_period_uses_the_scrape_interval(): void
    {
        $this->assertSame(15, Period::Hour->step());
    }
}
