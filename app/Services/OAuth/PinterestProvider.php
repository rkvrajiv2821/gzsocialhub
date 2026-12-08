<?php

namespace App\Services\OAuth;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;

class PinterestProvider extends OAuthProvider
{
    private const SCOPES = 'boards:read,pins:read,pins:write,user_accounts:read';

    private const API = 'https://api.pinterest.com/v5';

    public function key(): string
    {
        return 'pinterest';
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://www.pinterest.com/oauth/?'.http_build_query([
            'client_id' => $this->appId(),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'state' => $state,
        ]);
    }

    public function accounts(string $code): array
    {
        $token = Http::asForm()->withBasicAuth($this->appId(), $this->secret())->post(self::API.'/oauth/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri(),
        ]);
        $this->ensure($token->successful(), 'Pinterest rejected the sign-in.');

        $me = Http::withToken($token->json('access_token'))->get(self::API.'/user_account');
        $this->ensure($me->successful(), 'Pinterest did not return your profile.');

        return [[
            'platform' => 'pinterest',
            'id' => (string) ($me->json('id') ?? $me->json('username')),
            'name' => (string) $me->json('username'),
            'access_token' => $token->json('access_token'),
            'refresh_token' => $token->json('refresh_token'),
            'expires_at' => now()->addSeconds((int) $token->json('expires_in', 2592000))->toIso8601String(),
            'scopes' => self::SCOPES,
        ]];
    }

    public function refresh(SocialAccount $account): bool
    {
        if (! $account->refresh_token) {
            return false;
        }

        $response = Http::asForm()->withBasicAuth($this->appId(), $this->secret())->post(self::API.'/oauth/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $account->refresh_token,
        ]);
        if (! $response->successful()) {
            return false;
        }

        $account->update([
            'access_token' => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token') ?? $account->refresh_token,
            'token_expires_at' => now()->addSeconds((int) $response->json('expires_in', 2592000)),
        ]);

        return true;
    }

    /** @return array<string, string> board id => name */
    public function boards(SocialAccount $account): array
    {
        $response = Http::withToken($account->access_token)->get(self::API.'/boards', ['page_size' => 100]);
        $this->ensure($response->successful(), 'Pinterest did not return your boards.');

        return collect($response->json('items', []))->pluck('name', 'id')->all();
    }
}
