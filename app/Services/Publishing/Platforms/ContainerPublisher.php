<?php

namespace App\Services\Publishing\Platforms;

use App\Models\PostTarget;
use App\Services\Publishing\PublishingResult;

/** Instagram and Threads: create a media container, wait until ready, then publish it. */
abstract class ContainerPublisher extends BasePublisher
{
    abstract protected function createPath(PostTarget $target): string;

    abstract protected function publishPath(PostTarget $target): string;

    abstract protected function createPayload(PostTarget $target): array;

    abstract protected function statusField(): string;

    public function publish(PostTarget $target): PublishingResult
    {
        $client = fn () => $this->client($target->account)->asForm();
        $container = $target->platform_container_id;

        if ($container === null) {
            $created = $this->prepare(fn () => $client()->post($this->createPath($target), $this->createPayload($target)));
            if ($created instanceof PublishingResult) {
                return $created;
            }
            $container = (string) $created->json('id');
            if ($container === '') {
                return PublishingResult::failed('The platform did not return a media container ID.', $created->status());
            }
        }

        $check = $this->prepare(
            fn () => $this->client($target->account)->get("/{$container}", ['fields' => $this->statusField()]),
            $container,
        );
        if ($check instanceof PublishingResult) {
            return $check;
        }

        return match ($check->json($this->statusField())) {
            'FINISHED' => $this->commit(
                fn () => $client()->post($this->publishPath($target), ['creation_id' => $container]),
                'id', $container,
            ),
            'IN_PROGRESS' => PublishingResult::processing($container),
            // An earlier attempt did succeed, so never publish it a second time.
            'PUBLISHED' => PublishingResult::success(null, 'The platform reports this was already published.', 200, $container),
            // Drop the broken container so a retry builds a new one.
            default => PublishingResult::failed(
                (string) ($check->json('error_message') ?? 'The platform could not process the image.'),
                $check->status(),
            ),
        };
    }
}
