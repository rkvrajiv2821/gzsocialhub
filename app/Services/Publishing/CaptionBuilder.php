<?php

namespace App\Services\Publishing;

use App\Enums\Platform;
use App\Models\Post;

class CaptionBuilder
{
    /** The exact text sent to a platform; previews use the same method. */
    public static function build(Post $post, Platform $platform, ?string $override): string
    {
        $parts = [trim((string) ($override ?: $post->common_caption)), trim((string) $post->hashtags)];

        // Instagram captions are not clickable and Pinterest has its own link field.
        if (in_array($platform, [Platform::Facebook, Platform::Threads], true)) {
            $parts[] = trim((string) $post->destination_url);
        }

        return implode("\n\n", array_filter($parts, fn ($part) => $part !== ''));
    }
}
