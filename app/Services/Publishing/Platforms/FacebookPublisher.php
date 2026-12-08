<?php

namespace App\Services\Publishing\Platforms;

use App\Enums\Platform;
use App\Models\PostTarget;
use App\Models\SocialAccount;
use App\Services\Publishing\PublishingResult;

class FacebookPublisher extends BasePublisher
{
    protected function platform(): Platform
    {
        return Platform::Facebook;
    }

    protected function baseUrl(): string
    {
        return 'https://graph.facebook.com/'.config('social.meta.version');
    }

    protected function profilePath(SocialAccount $account): string
    {
        return "/{$account->platform_account_id}?fields=id";
    }

    public function publish(PostTarget $target): PublishingResult
    {
        return $this->commit(fn () => $this->client($target->account)->asForm()
            ->post("/{$target->account->platform_account_id}/photos", [
                'url' => $target->media->publicUrl(),
                'caption' => $this->caption($target),
            ]), 'post_id');
    }
}
