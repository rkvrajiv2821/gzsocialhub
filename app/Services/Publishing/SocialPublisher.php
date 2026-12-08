<?php

namespace App\Services\Publishing;

use App\Models\PostTarget;
use App\Models\SocialAccount;

interface SocialPublisher
{
    public function validateConnection(SocialAccount $account): bool;

    /** @return string[] problems that stop this target from being published */
    public function validateTarget(PostTarget $target): array;

    public function publish(PostTarget $target): PublishingResult;
}
