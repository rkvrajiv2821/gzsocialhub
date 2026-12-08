<x-layout title="Choose board">
    <h1 class="heading">Pinterest board for {{ $account->account_name }}</h1>
    <form method="POST" action="{{ route('accounts.boards.save', $account) }}" class="card space-y-3">
        @csrf
        @forelse ($boards as $id => $name)
            <label class="flex items-center gap-3 text-sm">
                <input type="radio" name="board_id" value="{{ $id }}" required @checked(($account->meta['board_id'] ?? null) == $id)> {{ $name }}
            </label>
        @empty
            <p class="text-sm text-stone-500">No boards found. Create one on Pinterest first.</p>
        @endforelse
        @if ($boards)<button class="btn btn-primary">Save board</button>@endif
    </form>
</x-layout>
