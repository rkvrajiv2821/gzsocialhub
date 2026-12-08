<?php

namespace App\Services\OAuth;

use App\Models\SocialAccount;
use RuntimeException;

abstract class OAuthProvider
{
    abstract public function key(): string;

    abstract public function authorizeUrl(string $state): string;

    /**
     * Exchange the authorisation code and list the accounts that can be linked.
     *
     * @return array<int, array{platform:string,id:string,name:string,access_token:string,refresh_token:?string,expires_at:?string,scopes:string}>
     */
    abstract public function accounts(string $code): array;

    /** Extend a token that is close to expiry. Returns false when not supported. */
    public function refresh(SocialAccount $account): bool
    {
        return false;
    }

    public function isConfigured(): bool
    {
        return filled(config("social.{$this->key()}.app_id")) && filled(config("social.{$this->key()}.app_secret"));
    }

    public function redirectUri(): string
    {
        return route('oauth.callback', ['provider' => $this->key()]);
    }

    protected function appId(): string
    {
        return (string) config("social.{$this->key()}.app_id");
    }

    protected function secret(): string
    {
        return (string) config("social.{$this->key()}.app_secret");
    }

    protected function ensure(bool $ok, string $message): void
    {
        if (! $ok) {
            throw new RuntimeException($message);
        }
    }

    public static function for(string $key): self
    {
        return app(match ($key) {
            'meta' => MetaProvider::class,
            'threads' => ThreadsProvider::class,
            'pinterest' => PinterestProvider::class,
        });
    }
}
