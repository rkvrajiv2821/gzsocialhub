<x-layout title="Calendar">
    @php
        $link = fn (array $change) => route('calendar', array_filter(array_merge(['view' => $mode, 'date' => $focus->toDateString(), 'brand' => $brandId ?: null], $change)));
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="heading">{{ $mode === 'day' ? $focus->format('d F Y') : $focus->format('F Y') }}</h1>
        <div class="flex flex-wrap gap-2">
            <a class="btn" href="{{ $link(['date' => $previous]) }}">‹ Previous</a>
            <a class="btn" href="{{ $link(['date' => now(\App\Support\Time::zone())->toDateString()]) }}">Today</a>
            <a class="btn" href="{{ $link(['date' => $next]) }}">Next ›</a>
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @foreach (['month', 'week', 'day', 'list'] as $option)
            <a class="btn {{ $mode === $option ? 'btn-primary' : '' }}" href="{{ $link(['view' => $option]) }}">{{ ucfirst($option) }}</a>
        @endforeach
        <form class="flex gap-2">
            <input type="hidden" name="view" value="{{ $mode }}"><input type="hidden" name="date" value="{{ $focus->toDateString() }}">
            <select name="brand" class="input w-auto" aria-label="Brand" onchange="this.form.submit()">
                <option value="">All brands</option>
                @foreach ($brands as $b)<option value="{{ $b->id }}" @selected($brandId === $b->id)>{{ $b->name }}</option>@endforeach
            </select>
        </form>
    </div>

    <div class="{{ in_array($mode, ['month', 'week'], true) ? 'grid gap-2 md:grid-cols-7' : 'space-y-2' }}">
        @foreach ($days as $day)
            @php($items = $targets->get($day->toDateString(), collect()))
            @continue($mode === 'list' && $items->isEmpty())
            <div @class(['card p-2!', 'opacity-50' => $mode === 'month' && $day->month !== $focus->month, 'hidden md:block' => $mode === 'month' && $items->isEmpty()])>
                <a class="text-xs font-medium text-stone-500" href="{{ $link(['view' => 'day', 'date' => $day->toDateString()]) }}">{{ $day->format('D d M') }}</a>
                @foreach ($items as $target)
                    <a href="{{ route('posts.show', $target->post_id) }}" class="mt-2 block rounded-lg bg-stone-50 p-2 text-xs break-words"
                       style="border-left: 3px solid {{ $target->post->brand->primary_color ?: '#a8a29e' }}">
                        <span class="font-medium">{{ \App\Support\Time::show($target->scheduled_at, 'h:i A') }}</span>
                        {{ $target->post->title }}<br>
                        <span class="text-stone-500">{{ $target->post->brand->name }} · {{ $target->account->platform->label() }}</span><br>
                        <x-status :value="$target->status" />
                    </a>
                @endforeach
                @if ($mode === 'day' && $items->isEmpty())<p class="mt-2 text-sm text-stone-500">Nothing scheduled.</p>@endif
            </div>
        @endforeach
    </div>
    @if ($mode === 'list' && $targets->isEmpty())<p class="card text-sm text-stone-500">Nothing scheduled in the next 60 days.</p>@endif
</x-layout>
