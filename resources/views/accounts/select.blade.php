<x-layout title="Choose account">
    <h1 class="heading">Choose the account for {{ $brand->name }}</h1>
    <form method="POST" action="{{ route('accounts.store') }}" class="card space-y-3">
        @csrf
        @foreach ($accounts as $account)
            <label class="flex items-center gap-3 text-sm">
                <input type="radio" name="account_id" value="{{ $account['id'] }}" required>
                <span>{{ $account['name'] }} <span class="text-stone-500">({{ ucfirst($account['platform']) }} · {{ $account['id'] }})</span></span>
            </label>
        @endforeach
        <button class="btn btn-primary">Connect selected account</button>
    </form>
</x-layout>
