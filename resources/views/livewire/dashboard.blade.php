<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h1 class="heading">Dashboard</h1>
        <a href="{{ route('posts.create') }}" class="btn btn-primary">New post</a>
    </div>

    <div class="card grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <label class="label">Brand
            <select class="input" wire:model.live="brand">
                <option value="">All brands</option>
                @foreach ($brands as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
            </select>
        </label>
        <label class="label">Publishing status
            <select class="input" wire:model.live="status">
                <option value="">Any status</option>
                @foreach (\App\Enums\PostStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </select>
        </label>
        <label class="label">Created from <input type="date" class="input" wire:model.live="from"></label>
        <label class="label">Created to <input type="date" class="input" wire:model.live="to"></label>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($cards as $label => $value)
            <div class="card">
                <p class="text-sm text-stone-500">{{ $label }}</p>
                <p class="mt-1 font-serif text-4xl">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card">
            <h2 class="mb-3 font-medium">Upcoming scheduled posts</h2>
            @forelse ($upcoming as $target)
                <a href="{{ route('posts.show', $target->post_id) }}" class="flex justify-between gap-3 border-t border-stone-200 py-2 text-sm">
                    <span>{{ $target->post->title }} <span class="text-stone-500">· {{ $target->account->platform->label() }}</span></span>
                    <span class="whitespace-nowrap text-stone-500">{{ \App\Support\Time::show($target->scheduled_at, 'd M, h:i A') }}</span>
                </a>
            @empty
                <p class="text-sm text-stone-500">Nothing is scheduled.</p>
            @endforelse
        </section>
        <section class="card">
            <h2 class="mb-3 font-medium">Recent publishing activity</h2>
            @forelse ($activity as $log)
                <a href="{{ route('posts.show', $log->post_id) }}" class="flex justify-between gap-3 border-t border-stone-200 py-2 text-sm">
                    <span>{{ $log->title }} <span class="text-stone-500">· {{ ucfirst($log->platform) }}</span></span>
                    <x-status :value="$log->status" />
                </a>
            @empty
                <p class="text-sm text-stone-500">No publishing activity yet.</p>
            @endforelse
        </section>
    </div>
</div>
