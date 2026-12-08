<x-layout title="Content">
    <div class="flex items-center justify-between">
        <h1 class="heading">Content</h1>
        <a href="{{ route('posts.create') }}" class="btn btn-primary">New post</a>
    </div>
    <form class="flex flex-wrap gap-2">
        <select name="brand" class="input w-auto" aria-label="Brand">
            <option value="">All brands</option>
            @foreach ($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach
        </select>
        <select name="status" class="input w-auto" aria-label="Status">
            <option value="">Any status</option>
            @foreach (\App\Enums\PostStatus::cases() as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach
        </select>
        <button class="btn mt-1">Filter</button>
    </form>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Title</th><th>Brand</th><th>Destinations</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($posts as $post)
                <tr>
                    <td><a class="font-medium underline" href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></td>
                    <td>{{ $post->brand->name }}</td>
                    <td>{{ $post->targets->map(fn ($t) => $t->account->platform->label())->join(', ') ?: '—' }}</td>
                    <td><x-status :value="$post->status" /></td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-stone-500">No posts found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $posts->links() }}
</x-layout>
