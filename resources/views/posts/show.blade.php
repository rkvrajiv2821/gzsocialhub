<x-layout :title="$post->title">
    @php
        $approved = $post->hasCurrentApproval();
        $open = $post->targets->contains(fn ($t) => in_array($t->status->value, ['pending', 'scheduled', 'cancelled'], true));
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="heading">{{ $post->title }}</h1>
            <p class="text-sm text-stone-500">{{ $post->brand->name }} · version {{ $post->content_version }} · <x-status :value="$post->status" /></p>
        </div>
        @if ($post->isEditable())<a class="btn" href="{{ route('posts.edit', $post) }}">Edit</a>@endif
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="space-y-4">
            @forelse ($post->targets as $target)
                <article class="card space-y-3">
                    <div class="flex justify-between gap-2 text-sm font-medium">
                        <span>{{ $target->account->platform->label() }} · {{ $target->account->account_name }}</span>
                        <x-status :value="$target->status" />
                    </div>
                    @if ($post->media)<img src="{{ route('media.show', $post->media) }}" alt="Post image" class="w-full rounded-lg">@endif
                    <p class="text-sm break-words whitespace-pre-line">{{ \App\Services\Publishing\CaptionBuilder::build($post, $target->account->platform, $target->platform_caption) }}</p>
                    @if ($target->scheduled_at && $target->status->value === 'scheduled')<p class="text-sm text-stone-500">Scheduled: {{ \App\Support\Time::show($target->scheduled_at) }}</p>@endif
                    @if ($target->published_at)<p class="text-sm text-stone-500">Published: {{ \App\Support\Time::show($target->published_at) }} · ID {{ $target->platform_post_id ?? 'not recorded' }}</p>@endif
                    @if ($target->last_error)<p class="text-sm text-red-700">{{ $target->last_error }}</p>@endif
                </article>
            @empty
                <div class="card">
                    @if ($post->media)<img src="{{ route('media.show', $post->media) }}" alt="Post image" class="mb-3 w-full rounded-lg">@endif
                    <p class="text-sm text-stone-500">No destinations selected.</p>
                </div>
            @endforelse
        </section>

        <section class="space-y-4">
            @if (in_array($post->status, [\App\Enums\PostStatus::Draft, \App\Enums\PostStatus::Rejected], true))
                <form method="POST" action="{{ route('posts.submit', $post) }}" class="card">
                    @csrf<button class="btn btn-primary">Submit for approval</button>
                </form>
            @endif

            @if ($post->status === \App\Enums\PostStatus::PendingApproval)
                <form method="POST" action="{{ route('posts.decide', $post) }}" class="card space-y-3">
                    @csrf
                    <input type="hidden" name="content_version" value="{{ $post->content_version }}">
                    <h2 class="font-medium">Review version {{ $post->content_version }}</h2>
                    <label class="label">Comments (optional)<textarea class="input" name="comments" rows="2"></textarea></label>
                    <div class="flex gap-2">
                        <button class="btn btn-primary" name="decision" value="approved">Approve</button>
                        <button class="btn btn-danger" name="decision" value="rejected">Reject</button>
                    </div>
                </form>
            @endif

            @if ($approved && $open)
                <div class="card space-y-3">
                    <h2 class="font-medium">Publish</h2>
                    <form method="POST" action="{{ route('posts.schedule', $post) }}" class="space-y-2">
                        @csrf
                        <label class="label">Date and time ({{ \App\Support\Time::zone() }})
                            <input class="input" type="datetime-local" name="scheduled_at" required>
                        </label>
                        <button class="btn">Schedule / reschedule</button>
                    </form>
                    <form method="POST" action="{{ route('posts.publish', $post) }}" onsubmit="return confirm('Publish now to all remaining destinations?')">
                        @csrf<button class="btn btn-primary">Publish now</button>
                    </form>
                </div>
            @endif

            @if ($post->status !== \App\Enums\PostStatus::Cancelled && $post->status !== \App\Enums\PostStatus::Published)
                <form method="POST" action="{{ route('posts.cancel', $post) }}" onsubmit="return confirm('Cancel the remaining destinations?')">
                    @csrf<button class="btn">Cancel post</button>
                </form>
            @endif

            <div class="card">
                <h2 class="mb-2 font-medium">Approval history</h2>
                @forelse ($post->approvals as $approval)
                    <div class="border-t border-stone-200 py-2 text-sm">
                        <x-status :value="$approval->decision" /> version {{ $approval->content_version }} · {{ \App\Support\Time::show($approval->decided_at) }}
                        @if ($approval->comments)<p class="text-stone-600">{{ $approval->comments }}</p>@endif
                    </div>
                @empty
                    <p class="text-sm text-stone-500">No decisions yet.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('Delete this post permanently?')">
                @csrf @method('DELETE')<button class="btn btn-danger">Delete post</button>
            </form>
        </section>
    </div>
</x-layout>
