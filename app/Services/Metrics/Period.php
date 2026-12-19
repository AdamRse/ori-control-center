<?php

namespace App\Services\Metrics;

/** History periods, each with a step giving ~240-365 points (never raw points on long periods). */
enum Period: string
{
    case Hour = '1h';
    case SixHours = '6h';
    case Day = '24h';
    case Week = '7d';
    case Month = '30d';
    case Year = '1y';

    public function label(): string
    {
        return match ($this) {
            self::Hour => '1 h',
            self::SixHours => '6 h',
            self::Day => '24 h',
            self::Week => '7 j',
            self::Month => '30 j',
            self::Year => '1 an',
        };
    }

    public function seconds(): int
    {
        return match ($this) {
            self::Hour => 3600,
            self::SixHours => 6 * 3600,
            self::Day => 86400,
            self::Week => 7 * 86400,
            self::Month => 30 * 86400,
            self::Year => 365 * 86400,
        };
    }

    /** Seconds between two points. */
    public function step(): int
    {
        return match ($this) {
            self::Hour => 15,
            self::SixHours => 60,
            self::Day => 300,
            self::Week => 1800,
            self::Month => 7200,
            self::Year => 86400,
        };
    }
}
