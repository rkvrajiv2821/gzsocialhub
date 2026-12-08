<?php

namespace App\Services\Publishing\Platforms;

use App\Enums\Platform;
use App\Models\PostTarget;
use App\Models\SocialAccount;
use App\Services\Publishing\CaptionBuilder;
use App\Services\Publishing\PublishingResult;
use App\Services\Publishing\SocialPublisher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class BasePublisher implements SocialPublisher
{
    abstract protected function platform(): Platform;

    abstract protected function baseUrl(): string;

    /** Path that returns the account's own profile, used to test the token. */
    abstract protected function profilePath(SocialAccount $account): string;

    protected function client(SocialAccount $account): PendingRequest
    {
        // The token travels in a header so it never appears in URLs or logs.
        return Http::baseUrl($this->baseUrl())
            ->withToken($account->access_token)
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(30);
    }

    public function validateConnection(SocialAccount $account): bool
    {
        if ($account->access_token === null) {
            return false;
        }

        return $this->client($account)->get($this->profilePath($account))->successful();
    }

    public function validateTarget(PostTarget $target): array
    {
        $errors = [];
        $caption = CaptionBuilder::build($target->post, $this->platform(), $target->platform_caption);

        if (mb_strlen($caption) > $this->platform()->captionLimit()) {
            $errors[] = "The caption is longer than {$this->platform()->captionLimit()} characters.";
        }
        if ($target->media === null) {
            $errors[] = 'An image is required.';
        }

        return $errors;
    }

    protected function caption(PostTarget $target): string
    {
        return CaptionBuilder::build($target->post, $this->platform(), $target->platform_caption);
    }

    /** A request made before anything can be public. A failure here is safe to retry. */
    protected function prepare(callable $request, ?string $containerId = null): Response|PublishingResult
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            return PublishingResult::failed('Could not reach the platform. Nothing was published.', null, $containerId);
        }

        return $response->successful()
            ? $response
            : PublishingResult::failed($this->describe($response), $response->status(), $containerId);
    }

    /** The request that makes content public. A timeout or server error leaves the outcome unknown. */
    protected function commit(callable $request, string $idKey = 'id', ?string $containerId = null): PublishingResult
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            return PublishingResult::unknown(
                'The connection dropped while publishing. Check the account before doing anything else.',
                null, $containerId,
            );
        }

        if ($response->serverError() || $response->status() === 408) {
            return PublishingResult::unknown($this->describe($response), $response->status(), $containerId);
        }
        if ($response->failed()) {
            return PublishingResult::failed($this->describe($response), $response->status(), $containerId);
        }

        $id = $response->json($idKey) ?? $response->json('id');

        return $id
            ? PublishingResult::success((string) $id, 'Published.', $response->status(), $containerId)
            : PublishingResult::unknown('The platform replied without a post ID.', $response->status(), $containerId);
    }

    protected function describe(Response $response): string
    {
        $message = $response->json('error.error_user_msg')
            ?? $response->json('error.message')
            ?? $response->json('message')
            ?? "The platform returned HTTP {$response->status()}.";

        return Str::limit((string) $message, 500);
    }
}
