<x-layout :title="$post ? 'Edit post' : 'New post'">
    <h1 class="heading">{{ $post ? 'Edit post' : 'New post' }}</h1>
    @if ($post && $post->status !== \App\Enums\PostStatus::Draft)
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Saving a change creates a new version. Any approval and schedule for this post will be removed.
        </p>
    @endif
    <livewire:content-studio :post="$post" />
</x-layout>
