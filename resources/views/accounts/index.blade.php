<x-layout title="Social accounts">
    <h1 class="heading">Social accounts</h1>
    <p class="text-sm text-stone-600">Accounts are connected only through each platform's official sign-in.</p>

    @foreach ($brands as $brand)
        <section class="card">
            <h2 class="mb-2 font-medium">{{ $brand->name }}</h2>
            @foreach ($platforms as $platform)
                @php($accounts = $brand->socialAccounts->where('platform', $platform))
                <div class="border-t border-stone-200 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-medium">{{ $platform->label() }}</p>
                        <div class="flex items-center gap-2">
                            @if ($accounts->isEmpty())<span class="badge">Not connected</span>@endif
                            @unless ($configured[$platform->value])<span class="text-xs text-stone-500">App keys not set in .env</span>@endunless
                            <form method="POST" action="{{ route('accounts.connect', [$brand, $platform->value]) }}">
                                @csrf
                                <button class="btn" @disabled(! $configured[$platform->value])>{{ $accounts->isEmpty() ? 'Connect' : 'Reconnect' }}</button>
                            </form>
                        </div>
                    </div>
                    @foreach ($accounts as $account)
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-stone-50 p-3 text-sm">
                            <div>
                                <p class="font-medium">{{ $account->account_name }} <x-status :value="$account->connection_status" /></p>
                                <p class="text-stone-500">ID {{ $account->platform_account_id }}
                                    · Token expires: {{ $account->token_expires_at ? \App\Support\Time::show($account->token_expires_at) : 'no fixed date' }}
                                    · Checked: {{ \App\Support\Time::show($account->last_checked_at) }}</p>
                                @if ($platform === \App\Enums\Platform::Pinterest)
                                    <p class="text-stone-500">Board: {{ $account->meta['board_name'] ?? 'not chosen' }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if ($platform === \App\Enums\Platform::Pinterest && $account->isUsable())
                                    <a class="btn" href="{{ route('accounts.boards', $account) }}">Choose board</a>
                                @endif
                                @if ($account->connection_status !== \App\Models\SocialAccount::DISCONNECTED)
                                    <form method="POST" action="{{ route('accounts.check', $account) }}">@csrf<button class="btn">Check</button></form>
                                    <form method="POST" action="{{ route('accounts.disconnect', $account) }}" onsubmit="return confirm('Disconnect this account?')">
                                        @csrf<button class="btn btn-danger">Disconnect</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </section>
    @endforeach
</x-layout>
