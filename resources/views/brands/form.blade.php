<x-layout :title="$brand->exists ? 'Edit brand' : 'Add brand'">
    <h1 class="heading">{{ $brand->exists ? $brand->name : 'Add brand' }}</h1>

    <form method="POST" enctype="multipart/form-data" class="card space-y-4"
          action="{{ $brand->exists ? route('brands.update', $brand) : route('brands.store') }}">
        @csrf
        @if ($brand->exists) @method('PUT') @endif

        <label class="label">Name <input class="input" name="name" required maxlength="150" value="{{ old('name', $brand->name) }}"></label>
        <label class="label">Description <textarea class="input" name="description" rows="3">{{ old('description', $brand->description) }}</textarea></label>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="label">Primary colour <input class="input" name="primary_color" placeholder="#FF5A1F" value="{{ old('primary_color', $brand->primary_color) }}"></label>
            <label class="label">Secondary colour <input class="input" name="secondary_color" placeholder="#0A0A0A" value="{{ old('secondary_color', $brand->secondary_color) }}"></label>
        </div>

        <label class="label">Typography guidance <textarea class="input" name="typography" rows="2">{{ old('typography', $brand->guideline?->typography) }}</textarea></label>
        <label class="label">Brand guidelines <textarea class="input" name="guidelines" rows="4">{{ old('guidelines', $brand->guideline?->guidelines) }}</textarea></label>
        <label class="label">Default hashtags <textarea class="input" name="default_hashtags" rows="2">{{ old('default_hashtags', $brand->default_hashtags) }}</textarea></label>
        <label class="label">Logo (JPG, PNG or WebP, up to 2 MB) <input class="input" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp"></label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active))> Brand is active
        </label>
        <button class="btn btn-primary">Save brand</button>
    </form>

    @if ($brand->exists)
        @can('delete', $brand)
            <form method="POST" action="{{ route('brands.destroy', $brand) }}" onsubmit="return confirm('Delete this brand?')">
                @csrf @method('DELETE')
                <button class="btn btn-danger">Delete brand</button>
            </form>
        @endcan
    @endif
</x-layout>
