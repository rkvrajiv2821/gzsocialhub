<div class="grid gap-6 lg:grid-cols-2">
    <form wire:submit="save" class="card space-y-4">
        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <label class="label">Brand
            <select class="input" wire:model.live="brandId" @disabled($postId)>
                <option value="">Select a brand</option>
                @foreach ($brands as $brand)<option value="{{ $brand->id }}">{{ $brand->name }}</option>@endforeach
            </select>
        </label>

        <label class="label">Image (JPG, PNG or WebP)
            <input type="file" class="input" wire:model="image" accept=".jpg,.jpeg,.png,.webp">
            <span wire:loading wire:target="image" class="text-sm text-stone-500">Uploading…</span>
        </label>

        <label class="label">Title <input class="input" wire:model="title" maxlength="255"></label>
        <label class="label">Common caption <textarea class="input" rows="5" wire:model.live.debounce.400ms="caption"></textarea></label>
        <label class="label">Hashtags <textarea class="input" rows="2" wire:model.live.debounce.400ms="hashtags"></textarea></label>
        <label class="label">Destination URL (optional) <input class="input" type="url" wire:model.live.debounce.400ms="url"></label>

        <fieldset>
            <legend class="label mb-2">Destinations</legend>
            @if ($brandId === '')
                <p class="text-sm text-stone-500">Select a brand to see its connected accounts.</p>
            @elseif ($accounts->isEmpty())
                <p class="text-sm text-stone-500">This brand has no connected accounts. <a class="text-brand underline" href="{{ route('accounts.index') }}">Connect one</a>. You can still save a draft.</p>
            @else
                @foreach ($accounts as $account)
                    <div class="border-t border-stone-200 py-2" wire:key="account-{{ $account->id }}">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" value="{{ $account->id }}" wire:model.live="selected">
                            {{ $account->platform->label() }} · {{ $account->account_name }}
                        </label>
                        @if (in_array((string) $account->id, $selected, true))
                            <textarea class="input" rows="2" wire:model.live.debounce.400ms="captions.{{ $account->id }}"
                                      placeholder="Custom caption for {{ $account->platform->label() }} (leave empty to use the common caption)"></textarea>
                        @endif
                    </div>
                @endforeach
            @endif
        </fieldset>

        <div class="flex flex-wrap gap-2">
            <button type="submit" class="btn" wire:loading.attr="disabled">Save draft</button>
            <button type="button" class="btn btn-primary" wire:click="submit" wire:loading.attr="disabled">Submit for approval</button>
        </div>
    </form>

    <section class="space-y-4">
        <h2 class="font-medium">Preview</h2>
        @forelse ($previews as $preview)
            <article class="card space-y-3" wire:key="preview-{{ $preview['account']->id }}">
                <p class="text-sm font-medium">{{ $preview['account']->platform->label() }} · {{ $preview['account']->account_name }}</p>
                @if ($imageUrl)<img src="{{ $imageUrl }}" alt="Post image" class="w-full rounded-lg">@endif
                <p class="text-sm break-words whitespace-pre-line">{{ $preview['text'] }}</p>
                <p class="text-xs {{ $preview['length'] > $preview['limit'] ? 'font-medium text-red-700' : 'text-stone-500' }}">{{ $preview['length'] }} / {{ $preview['limit'] }} characters</p>
            </article>
        @empty
            <div class="card">
                @if ($imageUrl)<img src="{{ $imageUrl }}" alt="Post image" class="w-full rounded-lg">@endif
                <p class="text-sm text-stone-500">Select a destination to see its preview.</p>
            </div>
        @endforelse
    </section>
</div>
