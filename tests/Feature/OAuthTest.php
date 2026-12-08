<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OAuthTest extends TestCase
{
    use RefreshDatabase;

    private function start(string $platform): string
    {
        config([
            'social.meta' => ['app_id' => 'a', 'app_secret' => 'b', 'version' => 'v27.0'],
            'social.pinterest' => ['app_id' => 'a', 'app_secret' => 'b'],
        ]);
        $location = $this->post("/accounts/connect/{$this->brand()->id}/{$platform}")
            ->assertRedirect()->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        return $query['state'];
    }

    public function test_wrong_state_is_refused(): void
    {
        $this->admin();
        $this->start('facebook');

        $this->get('/oauth/meta/callback?code=x&state=forged')->assertSessionHasErrors('action');

        Http::assertNothingSent();
        $this->assertSame(0, SocialAccount::count());
    }

    public function test_connecting_instagram_through_meta(): void
    {
        $this->admin();
        $state = $this->start('instagram');
        Http::fake([
            '*/oauth/access_token' => Http::response(['access_token' => 'user-token']),
            '*/me/accounts*' => Http::response(['data' => [[
                'id' => '10', 'name' => 'Page', 'access_token' => 'page-secret',
                'instagram_business_account' => ['id' => '20', 'username' => 'glymzo_ig'],
            ]]]),
        ]);

        $this->get("/oauth/meta/callback?code=x&state={$state}")->assertRedirect('/accounts/select');
        $this->get('/accounts/select')->assertSee('glymzo_ig')->assertDontSee('page-secret');
        $this->post('/accounts/select', ['account_id' => '20'])->assertRedirect('/accounts');

        $account = SocialAccount::sole();
        $this->assertSame('instagram', $account->platform->value);
        $this->assertSame('page-secret', $account->access_token);

        $this->post("/accounts/{$account->id}/disconnect");
        $this->assertNull($account->fresh()->access_token);
        $this->assertSame('disconnected', $account->fresh()->connection_status);
    }

    public function test_pinterest_tokens_are_refreshed_before_expiry(): void
    {
        $this->admin();
        config(['social.pinterest' => ['app_id' => 'a', 'app_secret' => 'b']]);
        $account = $this->account('pinterest');
        $account->update(['refresh_token' => 'r1', 'token_expires_at' => now()->addDays(2)]);
        Http::fake(['*/oauth/token' => Http::response(['access_token' => 'new', 'expires_in' => 2592000])]);

        $this->artisan('social:refresh-tokens')->assertSuccessful();

        $this->assertSame('new', $account->fresh()->access_token);
        $this->assertTrue($account->fresh()->token_expires_at->isAfter(now()->addDays(25)));
    }
}
