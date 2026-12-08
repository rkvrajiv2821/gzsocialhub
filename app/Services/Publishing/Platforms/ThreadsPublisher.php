<?php

namespace App\Services\Publishing\Platforms;

use App\Enums\Platform;
use App\Models\PostTarget;
use App\Models\SocialAccount;

class ThreadsPublisher extends ContainerPublisher
{
    protected function platform(): Platform
    {
        return Platform::Threads;
    }

    protected function baseUrl(): string
    {
        return 'https://graph.threads.com/v1.0';
    }

    protected function profilePath(SocialAccount $account): string
    {
        return '/me?fields=id';
    }

    protected function createPath(PostTarget $target): string
    {
        return "/{$target->account->platform_account_id}/threads";
    }

    protected function publishPath(PostTarget $target): string
    {
        return "/{$target->account->platform_account_id}/threads_publish";
    }

    protected function createPayload(PostTarget $target): array
    {
        return ['media_type' => 'IMAGE', 'image_url' => $target->media->publicUrl(), 'text' => $this->caption($target)];
    }

    protected function statusField(): string
    {
        return 'status';
    }
}
