<?php

namespace App\Services\Publishing;

final class PublishingResult
{
    public const SUCCESS = 'success';

    /** Nothing was published; retrying is safe. */
    public const FAILED = 'failed';

    /** The platform may or may not have published. Never retried automatically. */
    public const UNKNOWN = 'unknown';

    /** The platform is still processing the media; check again later. */
    public const PROCESSING = 'processing';

    private function __construct(
        public readonly string $outcome,
        public readonly ?string $platformPostId = null,
        public readonly ?string $containerId = null,
        public readonly ?int $responseCode = null,
        public readonly string $summary = '',
    ) {}

    public static function success(?string $postId, string $summary = 'Published.', ?int $code = 200, ?string $containerId = null): self
    {
        return new self(self::SUCCESS, $postId, $containerId, $code, $summary);
    }

    public static function failed(string $summary, ?int $code = null, ?string $containerId = null): self
    {
        return new self(self::FAILED, null, $containerId, $code, $summary);
    }

    public static function unknown(string $summary, ?int $code = null, ?string $containerId = null): self
    {
        return new self(self::UNKNOWN, null, $containerId, $code, $summary);
    }

    public static function processing(string $containerId): self
    {
        return new self(self::PROCESSING, null, $containerId, null, 'The platform is still processing the image.');
    }
}
