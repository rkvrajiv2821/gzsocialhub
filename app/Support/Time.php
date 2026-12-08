<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/** The only place where UTC and the display timezone are converted. */
class Time
{
    public static function zone(): string
    {
        return config('social.display_timezone');
    }

    public static function show(?DateTimeInterface $time, string $format = 'd M Y, h:i A'): string
    {
        return $time ? CarbonImmutable::instance($time)->setTimezone(self::zone())->format($format) : '—';
    }

    /** Parse a value typed by the administrator (display timezone) into UTC. */
    public static function fromInput(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, self::zone())->utc();
    }
}
