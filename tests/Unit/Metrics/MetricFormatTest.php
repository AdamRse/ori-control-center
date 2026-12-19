<?php

namespace Tests\Unit\Metrics;

use App\Services\Metrics\MetricFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MetricFormatTest extends TestCase
{
    public static function values(): array
    {
        return [
            'percent' => [18.4, '%', ['18', '%']],
            'small percent' => [4.25, '%', ['4,3', '%']],
            'celsius' => [52.34, '°C', ['52,3', '°C']],
            'bytes' => [3.1 * 1024 ** 3, 'B', ['3,10', 'Go']],
            'raw bytes' => [512, 'B', ['512', 'o']],
            'rate' => [1.24 * 1024 ** 2, 'B/s', ['1,24', 'Mo/s']],
            'big rate' => [182.4 * 1024, 'B/s', ['182', 'Ko/s']],
            'load' => [0.4213, '', ['0,42', '']],
            'thousands' => [12345.0, '', ["12\u{202F}345,00", '']],
            'uptime' => [12 * 86400 + 4 * 3600 + 59, 's', ["12\u{00A0}j 4\u{00A0}h", '']],
            'null percent' => [null, '%', ['—', '%']],
            'null bytes' => [null, 'B/s', ['—', '']],
        ];
    }

    #[DataProvider('values')]
    public function test_split(?float $value, string $unit, array $expected): void
    {
        $this->assertSame($expected, MetricFormat::split($value, $unit));
    }

    public function test_format_joins_value_and_unit(): void
    {
        $this->assertSame("87\u{00A0}%", MetricFormat::format(87, '%'));
        $this->assertSame('0,42', MetricFormat::format(0.42, ''));
        $this->assertSame('—', MetricFormat::format(null, 'B'));
    }

    public function test_short_durations(): void
    {
        $this->assertSame("4\u{00A0}h 12\u{00A0}min", MetricFormat::duration(4 * 3600 + 12 * 60));
        $this->assertSame("3\u{00A0}min", MetricFormat::duration(200));
    }
}
