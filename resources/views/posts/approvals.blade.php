<x-layout title="Approvals">
    <h1 class="heading">Waiting for approval</h1>
    @forelse ($posts as $post)
        <article class="card flex flex-wrap items-center gap-4">
            @if ($post->media)<img src="{{ route('media.show', $post->media) }}" alt="" class="h-20 w-20 rounded-lg object-cover">@endif
            <div class="flex-1">
                <p class="font-medium">{{ $post->title }}</p>
                <p class="text-sm text-stone-500">{{ $post->brand->name }} · version {{ $post->content_version }} · {{ $post->targets->map(fn ($t) => $t->account->platform->label())->join(', ') }}</p>
            </div>
            <a href="{{ route('posts.show', $post) }}" class="btn btn-primary">Review</a>
        </article>
    @empty
        <p class="card text-sm text-stone-500">Nothing is waiting for approval.</p>
    @endforelse
    {{ $posts->links() }}
</x-layout>
