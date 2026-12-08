<x-layout title="Brands">
    <div class="flex items-center justify-between">
        <h1 class="heading">Brands</h1>
        <a href="{{ route('brands.create') }}" class="btn">Add brand</a>
    </div>
    <div class="grid gap-4 md:grid-cols-3">
        @forelse ($brands as $brand)
            <article class="card space-y-3" style="border-top: 4px solid {{ $brand->primary_color ?: '#d6d3d1' }}">
                @if ($brand->logo_path)
                    <img src="{{ route('brands.logo', $brand) }}?v={{ $brand->updated_at?->timestamp }}" alt="{{ $brand->name }} logo" class="h-14 w-14 rounded-lg object-contain">
                @endif
                <h2 class="font-medium">{{ $brand->name }}</h2>
                <p class="line-clamp-3 text-sm text-stone-600">{{ $brand->description }}</p>
                <p class="text-sm text-stone-500">{{ $brand->posts_count }} posts · {{ $brand->social_accounts_count }} accounts</p>
                <div class="flex items-center justify-between">
                    <span class="badge">{{ $brand->is_active ? 'Active' : 'Inactive' }}</span>
                    <a href="{{ route('brands.edit', $brand) }}" class="btn">Edit</a>
                </div>
            </article>
        @empty
            <p class="text-sm text-stone-500">No brands yet.</p>
        @endforelse
    </div>
</x-layout>
