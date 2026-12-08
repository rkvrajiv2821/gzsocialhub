<?php

namespace App\Console\Commands;

use App\Services\Publishing\PublishingManager;
use Illuminate\Console\Command;

class PublishDue extends Command
{
    protected $signature = 'social:publish-due';

    protected $description = 'Publish approved destinations that are due';

    public function handle(PublishingManager $manager): int
    {
        $this->info("Processed {$manager->publishDue()} destination(s).");

        return self::SUCCESS;
    }
}
