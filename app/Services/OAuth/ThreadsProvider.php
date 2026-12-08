<?php

namespace App\Services\OAuth;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;

class ThreadsProvider extends OAuthProvider
{
    private const SCOPES = 'threads_basic,threads_content_publish';

    private const GRAPH = 'https://graph.threads.com';

    public function key(): string
    {
        return 'threads';
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://threads.com/oauth/authorize?'.http_build_query([
            'client_id' => $this->appId(),
            'redirect_uri' => $this->redirectUri(),
            'scope' => self::SCOPES,
            'response_type' => 'code',
            'state' => $state,
        ]);
    }

    public function accounts(string $code): array
    {
        $short = Http::asForm()->post(self::GRAPH.'/oauth/access_token', [
            'client_id' => $this->appId(),
            'client_secret' => $this->secret(),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->redirectUri(),
        ]);
        $this->ensure($short->successful(), 'Threads rejected the sign-in.');

        // Threads documents these two calls as GET with query parameters.
        $long = Http::get(self::GRAPH.'/access_token', [
            'grant_type' => 'th_exchange_token',
            'client_secret' => $this->secret(),
            'access_token' => $short->json('access_token'),
        ]);
        $this->ensure($long->successful(), 'Threads did not issue a long-lived token.');

        $me = Http::withToken($long->json('access_token'))->get(self::GRAPH.'/v1.0/me', ['fields' => 'id,username']);
        $this->ensure($me->successful(), 'Threads did not return your profile.');

        return [[
            'platform' => 'threads',
            'id' => (string) $me->json('id'),
            'name' => (string) $me->json('username'),
            'access_token' => $long->json('access_token'),
            'refresh_token' => null,
            'expires_at' => now()->addSeconds((int) $long->json('expires_in', 5184000))->toIso8601String(),
            'scopes' => self::SCOPES,
        ]];
    }

    public function refresh(SocialAccount $account): bool
    {
        $response = Http::get(self::GRAPH.'/refresh_access_token', [
            'grant_type' => 'th_refresh_token',
            'access_token' => $account->access_token,
        ]);
        if (! $response->successful()) {
            return false;
        }

        $account->update([
            'access_token' => $response->json('access_token'),
            'token_expires_at' => now()->addSeconds((int) $response->json('expires_in', 5184000)),
        ]);

        return true;
    }
}
