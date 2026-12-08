<?php

namespace App\Services\Publishing\Platforms;

use App\Enums\Platform;
use App\Models\PostTarget;
use App\Models\SocialAccount;
use App\Services\Publishing\PublishingResult;
use Illuminate\Support\Str;

class PinterestPublisher extends BasePublisher
{
    protected function platform(): Platform
    {
        return Platform::Pinterest;
    }

    protected function baseUrl(): string
    {
        return 'https://api.pinterest.com/v5';
    }

    protected function profilePath(SocialAccount $account): string
    {
        return '/user_account';
    }

    public function validateTarget(PostTarget $target): array
    {
        $errors = parent::validateTarget($target);

        if (empty($target->account->meta['board_id'])) {
            $errors[] = 'Choose a board for this account on the Social Accounts screen.';
        }

        return $errors;
    }

    public function publish(PostTarget $target): PublishingResult
    {
        return $this->commit(fn () => $this->client($target->account)->asJson()->post('/pins', array_filter([
            'board_id' => $target->account->meta['board_id'],
            'title' => Str::limit($target->post->title, 100, ''),
            'description' => $this->caption($target),
            'link' => $target->post->destination_url,
            'media_source' => ['source_type' => 'image_url', 'url' => $target->media->publicUrl()],
        ])));
    }
}
