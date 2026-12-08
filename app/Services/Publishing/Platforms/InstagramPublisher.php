<?php

namespace App\Services\Publishing\Platforms;

use App\Enums\Platform;
use App\Models\PostTarget;
use App\Models\SocialAccount;

class InstagramPublisher extends ContainerPublisher
{
    protected function platform(): Platform
    {
        return Platform::Instagram;
    }

    protected function baseUrl(): string
    {
        return 'https://graph.facebook.com/'.config('social.meta.version');
    }

    protected function profilePath(SocialAccount $account): string
    {
        return "/{$account->platform_account_id}?fields=id";
    }

    protected function createPath(PostTarget $target): string
    {
        return "/{$target->account->platform_account_id}/media";
    }

    protected function publishPath(PostTarget $target): string
    {
        return "/{$target->account->platform_account_id}/media_publish";
    }

    protected function createPayload(PostTarget $target): array
    {
        return ['image_url' => $target->media->publicUrl(), 'caption' => $this->caption($target)];
    }

    protected function statusField(): string
    {
        return 'status_code';
    }

    public function validateTarget(PostTarget $target): array
    {
        $errors = parent::validateTarget($target);

        if ($media = $target->media) {
            $ratio = $media->width / $media->height;
            if ($ratio < 0.8 || $ratio > 1.91) {
                $errors[] = 'The image shape must be between 4:5 (portrait) and 1.91:1 (landscape).';
            }
        }
        if (preg_match_all('/#[\p{L}\p{N}_]+/u', $this->caption($target)) > 30) {
            $errors[] = 'Instagram allows at most 30 hashtags.';
        }

        return $errors;
    }
}
