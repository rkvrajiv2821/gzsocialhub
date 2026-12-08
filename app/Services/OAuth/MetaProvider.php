<?php

namespace App\Services\OAuth;

use Illuminate\Support\Facades\Http;

/** Facebook Login: yields Page accounts and the Instagram accounts linked to those Pages. */
class MetaProvider extends OAuthProvider
{
    private const SCOPES = 'pages_show_list,pages_read_engagement,pages_manage_posts,instagram_basic,instagram_content_publish,business_management';

    public function key(): string
    {
        return 'meta';
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://www.facebook.com/'.config('social.meta.version').'/dialog/oauth?'.http_build_query([
            'client_id' => $this->appId(),
            'redirect_uri' => $this->redirectUri(),
            'state' => $state,
            'response_type' => 'code',
            'scope' => self::SCOPES,
        ]);
    }

    public function accounts(string $code): array
    {
        $base = 'https://graph.facebook.com/'.config('social.meta.version');

        $short = Http::asForm()->post("{$base}/oauth/access_token", [
            'client_id' => $this->appId(),
            'client_secret' => $this->secret(),
            'redirect_uri' => $this->redirectUri(),
            'code' => $code,
        ]);
        $this->ensure($short->successful(), 'Meta rejected the sign-in.');

        // Page tokens obtained with a long-lived user token do not expire on a timer.
        $long = Http::asForm()->post("{$base}/oauth/access_token", [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $this->appId(),
            'client_secret' => $this->secret(),
            'fb_exchange_token' => $short->json('access_token'),
        ]);
        $this->ensure($long->successful(), 'Meta did not issue a long-lived token.');

        $pages = Http::withToken($long->json('access_token'))->get("{$base}/me/accounts", [
            'fields' => 'id,name,access_token,instagram_business_account{id,username}',
            'limit' => 100,
        ]);
        $this->ensure($pages->successful(), 'Meta did not return your Pages.');

        $accounts = [];
        foreach ($pages->json('data', []) as $page) {
            $common = [
                'access_token' => $page['access_token'],
                'refresh_token' => null,
                'expires_at' => null,
                'scopes' => self::SCOPES,
            ];
            $accounts[] = ['platform' => 'facebook', 'id' => (string) $page['id'], 'name' => $page['name']] + $common;

            if ($instagram = $page['instagram_business_account'] ?? null) {
                $accounts[] = [
                    'platform' => 'instagram',
                    'id' => (string) $instagram['id'],
                    'name' => $instagram['username'] ?? $page['name'],
                ] + $common;
            }
        }

        return $accounts;
    }
}
