<x-layout title="Publishing history">
    <h1 class="heading">Publishing history</h1>
    <form class="flex flex-wrap gap-2">
        <select name="brand" class="input w-auto" aria-label="Brand">
            <option value="">All brands</option>
            @foreach ($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach
        </select>
        <select name="status" class="input w-auto" aria-label="Status">
            <option value="">Any status</option>
            @foreach (\App\Enums\TargetStatus::cases() as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach
        </select>
        <button class="btn mt-1">Filter</button>
    </form>

    @forelse ($targets as $target)
        <article class="card space-y-2 text-sm">
            <div class="flex flex-wrap justify-between gap-2">
                <p><a class="font-medium underline" href="{{ route('posts.show', $target->post_id) }}">{{ $target->post->title }}</a>
                    · {{ $target->post->brand->name }} · {{ $target->account->platform->label() }} / {{ $target->account->account_name }}</p>
                <x-status :value="$target->status" />
            </div>
            <p class="text-stone-500">Scheduled: {{ \App\Support\Time::show($target->scheduled_at) }} · Published: {{ \App\Support\Time::show($target->published_at) }}</p>
            @if ($target->last_error)<p class="text-red-700">{{ $target->last_error }}</p>@endif

            @if ($target->status->value === 'failed')
                <form method="POST" action="{{ route('history.retry', $target) }}">@csrf<button class="btn">Retry</button></form>
            @elseif ($target->status->value === 'needs_reconciliation')
                <div class="rounded-lg bg-amber-50 p-3">
                    <p class="mb-2">Open the account on {{ $target->account->platform->label() }} and check whether this post is there.</p>
                    <form method="POST" action="{{ route('history.reconcile', $target) }}" class="flex flex-wrap gap-2">
                        @csrf
                        <input class="input mt-0 w-auto" name="platform_post_id" placeholder="Post ID or link (optional)">
                        <button class="btn" name="outcome" value="published">It was published</button>
                        <button class="btn" name="outcome" value="not_published">It was not published</button>
                    </form>
                </div>
            @endif

            @if ($target->logs->isNotEmpty())
                <details>
                    <summary class="cursor-pointer text-stone-500">Attempts ({{ $target->logs->count() }})</summary>
                    @foreach ($target->logs as $log)
                        <p class="border-t border-stone-200 py-1">{{ \App\Support\Time::show($log->created_at) }} · <x-status :value="$log->status" />
                            @if ($log->response_code) HTTP {{ $log->response_code }} @endif · {{ $log->response_summary }}</p>
                    @endforeach
                </details>
            @endif
        </article>
    @empty
        <p class="card text-sm text-stone-500">No publishing history yet.</p>
    @endforelse
    {{ $targets->links() }}
</x-layout>
