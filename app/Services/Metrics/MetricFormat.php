<?php

namespace App\Services\Metrics;

/**
 * French formatting of raw metric values for the server-rendered dashboard.
 * Mirrors resources/js/core/format.js (keep both aligned).
 */
class MetricFormat
{
    /** Narrow no-break space: French thousands separator. */
    private const THOUSANDS = "\u{202F}";

    private const BYTE_UNITS = ['o', 'Ko', 'Mo', 'Go', 'To'];

    public static function number(float $value, int $decimals = 0): string
    {
        return number_format($value, $decimals, ',', self::THOUSANDS);
    }

    /**
     * Value and unit of a raw value in a catalog unit (see Metric::unit()); null → "—".
     *
     * @return array{0: string, 1: string}
     */
    public static function split(?float $value, string $unit): array
    {
        if ($value === null) {
            return ['—', $unit === 'B' || $unit === 'B/s' ? '' : $unit];
        }

        return match ($unit) {
            '%' => [self::number($value, $value < 10 ? 1 : 0), '%'],
            '°C' => [self::number($value, 1), '°C'],
            'B' => self::bytes($value),
            'B/s' => (fn (array $bytes) => [$bytes[0], $bytes[1].'/s'])(self::bytes($value)),
            's' => [self::duration($value), ''],
            default => [self::number($value, 2), $unit],
        };
    }

    /** Value and unit joined with a no-break space. */
    public static function format(?float $value, string $unit): string
    {
        return implode("\u{00A0}", array_filter(self::split($value, $unit), fn (string $part) => $part !== ''));
    }

    /** @return array{0: string, 1: string} */
    public static function bytes(float $bytes): array
    {
        $i = 0;
        while (abs($bytes) >= 1024 && $i < count(self::BYTE_UNITS) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return [self::number($bytes, $i === 0 ? 0 : (abs($bytes) < 10 ? 2 : (abs($bytes) < 100 ? 1 : 0))), self::BYTE_UNITS[$i]];
    }

    /** "12 j 4 h", "4 h 12 min", "12 min". */
    public static function duration(float $seconds): string
    {
        $minutes = intdiv((int) $seconds, 60);
        [$d, $h, $m] = [intdiv($minutes, 1440), intdiv($minutes % 1440, 60), $minutes % 60];

        return match (true) {
            $d > 0 => "{$d}\u{00A0}j {$h}\u{00A0}h",
            $h > 0 => "{$h}\u{00A0}h {$m}\u{00A0}min",
            default => "{$m}\u{00A0}min",
        };
    }
}
