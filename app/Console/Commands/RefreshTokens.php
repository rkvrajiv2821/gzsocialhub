<?php

namespace App\Console\Commands;

use App\Models\SocialAccount;
use App\Services\OAuth\OAuthProvider;
use Illuminate\Console\Command;
use Throwable;

class RefreshTokens extends Command
{
    protected $signature = 'social:refresh-tokens';

    protected $description = 'Extend access tokens that are close to expiry';

    public function handle(): int
    {
        $accounts = SocialAccount::where('connection_status', SocialAccount::CONNECTED)
            ->whereNotNull('token_expires_at')
            ->where('token_expires_at', '<', now()->addDays(10))
            ->get();

        foreach ($accounts as $account) {
            try {
                $refreshed = OAuthProvider::for($account->platform->provider())->refresh($account);
            } catch (Throwable $e) {
                report($e);
                $refreshed = false;
            }

            if (! $refreshed && $account->token_expires_at->isPast()) {
                $account->update(['connection_status' => SocialAccount::ERROR]);
            }
            $this->line("{$account->platform->label()} {$account->account_name}: ".($refreshed ? 'refreshed' : 'not refreshed'));
        }

        return self::SUCCESS;
    }
}
