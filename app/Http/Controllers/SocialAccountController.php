<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\SocialAccount;
use App\Services\OAuth\OAuthProvider;
use App\Services\OAuth\PinterestProvider;
use App\Services\Publishing\PublishingManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class SocialAccountController extends Controller
{
    public function index(): View
    {
        return view('accounts.index', [
            'brands' => Brand::with('socialAccounts')->orderBy('id')->get(),
            'platforms' => Platform::cases(),
            'configured' => collect(Platform::cases())->mapWithKeys(
                fn (Platform $p) => [$p->value => OAuthProvider::for($p->provider())->isConfigured()]
            ),
        ]);
    }

    public function connect(Request $request, Brand $brand, Platform $platform): RedirectResponse
    {
        $provider = OAuthProvider::for($platform->provider());
        if (! $provider->isConfigured()) {
            return back()->withErrors(['action' => "Add the {$platform->label()} app ID and secret to .env first."]);
        }

        $state = Str::random(40);
        $request->session()->put('oauth', [
            'state' => $state,
            'provider' => $provider->key(),
            'brand_id' => $brand->id,
            'platform' => $platform->value,
        ]);

        return redirect()->away($provider->authorizeUrl($state));
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        // pull() makes the state single-use.
        $pending = $request->session()->pull('oauth');

        if (! $pending || $pending['provider'] !== $provider
            || ! hash_equals($pending['state'], (string) $request->query('state'))) {
            return redirect()->route('accounts.index')
                ->withErrors(['action' => 'The sign-in could not be verified. Please start again.']);
        }
        if (! $request->query('code')) {
            return redirect()->route('accounts.index')->withErrors(['action' => 'The sign-in was cancelled.']);
        }

        try {
            $found = OAuthProvider::for($provider)->accounts((string) $request->query('code'));
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('accounts.index')
                ->withErrors(['action' => 'Could not connect. Check the app settings and permissions, then try again.']);
        }

        $matches = array_values(array_filter($found, fn ($a) => $a['platform'] === $pending['platform']));
        if (! $matches) {
            return redirect()->route('accounts.index')->withErrors(['action' => 'No eligible account was found. Instagram needs a professional account linked to a Facebook Page.']);
        }

        $request->session()->put('oauth_choices', [
            'brand_id' => $pending['brand_id'],
            'accounts' => Crypt::encrypt($matches),
        ]);

        return redirect()->route('accounts.select');
    }

    public function select(Request $request): View|RedirectResponse
    {
        $choices = $request->session()->get('oauth_choices');
        if (! $choices) {
            return redirect()->route('accounts.index');
        }

        return view('accounts.select', [
            'brand' => Brand::findOrFail($choices['brand_id']),
            // Only names and IDs reach the page; tokens stay on the server.
            'accounts' => array_map(
                fn ($a) => ['id' => $a['id'], 'name' => $a['name'], 'platform' => $a['platform']],
                Crypt::decrypt($choices['accounts']),
            ),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['account_id' => ['required', 'string']]);
        $choices = $request->session()->get('oauth_choices');
        abort_unless((bool) $choices, 419);

        $chosen = collect(Crypt::decrypt($choices['accounts']))->firstWhere('id', $request->input('account_id'));
        abort_unless((bool) $chosen, 422);

        $account = SocialAccount::updateOrCreate(
            ['brand_id' => $choices['brand_id'], 'platform' => $chosen['platform'], 'platform_account_id' => $chosen['id']],
            [
                'account_name' => $chosen['name'],
                'access_token' => $chosen['access_token'],
                'refresh_token' => $chosen['refresh_token'],
                'token_expires_at' => $chosen['expires_at'],
                'granted_scopes' => $chosen['scopes'],
                'connection_status' => SocialAccount::CONNECTED,
                'last_checked_at' => now(),
            ],
        );

        $request->session()->forget('oauth_choices');
        AuditLog::record('account.connected', $account);

        return redirect()->route('accounts.index')->with('status', "{$account->account_name} connected.");
    }

    public function check(SocialAccount $account, PublishingManager $publishing): RedirectResponse
    {
        try {
            $ok = $publishing->publisherFor($account->platform)->validateConnection($account);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['action' => 'Could not reach the platform. The status was left unchanged.']);
        }

        $account->update([
            'connection_status' => $ok ? SocialAccount::CONNECTED : ($account->access_token ? SocialAccount::ERROR : SocialAccount::DISCONNECTED),
            'last_checked_at' => now(),
        ]);

        return $ok
            ? back()->with('status', "{$account->account_name} is working.")
            : back()->withErrors(['action' => "{$account->account_name} is not working. Reconnect it."]);
    }

    public function disconnect(SocialAccount $account): RedirectResponse
    {
        $account->update([
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'connection_status' => SocialAccount::DISCONNECTED,
        ]);
        AuditLog::record('account.disconnected', $account);

        return back()->with('status', "{$account->account_name} disconnected.");
    }

    public function boards(SocialAccount $account, PinterestProvider $pinterest): View|RedirectResponse
    {
        abort_unless($account->platform === Platform::Pinterest && $account->isUsable(), 404);

        try {
            $boards = $pinterest->boards($account);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('accounts.index')->withErrors(['action' => 'Could not load boards from Pinterest.']);
        }

        return view('accounts.boards', compact('account', 'boards'));
    }

    public function saveBoard(Request $request, SocialAccount $account, PinterestProvider $pinterest): RedirectResponse
    {
        abort_unless($account->platform === Platform::Pinterest && $account->isUsable(), 404);
        $boards = $pinterest->boards($account);
        $data = $request->validate(['board_id' => ['required', 'in:'.implode(',', array_keys($boards))]]);

        $account->update(['meta' => ['board_id' => $data['board_id'], 'board_name' => $boards[$data['board_id']]]]);
        AuditLog::record('account.board_selected', $account);

        return redirect()->route('accounts.index')->with('status', 'Board saved.');
    }
}
