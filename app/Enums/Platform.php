<?php

namespace App\Enums;

enum Platform: string
{
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case Threads = 'threads';
    case Pinterest = 'pinterest';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** OAuth provider that issues credentials for this platform. */
    public function provider(): string
    {
        return match ($this) {
            self::Instagram, self::Facebook => 'meta',
            self::Threads => 'threads',
            self::Pinterest => 'pinterest',
        };
    }

    public function captionLimit(): int
    {
        return match ($this) {
            self::Instagram => 2200,
            self::Facebook => 63206,
            self::Threads => 500,
            self::Pinterest => 800,
        };
    }
}
