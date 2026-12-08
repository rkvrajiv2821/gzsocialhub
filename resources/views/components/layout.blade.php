@props(['title' => 'GLYMZO Social Hub'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · GLYMZO Social Hub</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-stone-100 font-sans text-stone-900 antialiased">
@auth
    @php
        $nav = [
            'dashboard' => 'Dashboard', 'posts.index' => 'Content', 'approvals' => 'Approvals',
            'calendar' => 'Calendar', 'history' => 'History', 'brands.index' => 'Brands', 'accounts.index' => 'Accounts',
        ];
    @endphp
    <header class="bg-stone-950 text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="font-serif text-2xl">GLYMZO<span class="text-brand">.</span></a>
            <nav class="order-last flex w-full gap-1 overflow-x-auto md:order-none md:w-auto">
                @foreach ($nav as $name => $label)
                    <a href="{{ route($name) }}" @class([
                        'rounded-lg px-3 py-1.5 text-sm whitespace-nowrap hover:bg-white/10',
                        'bg-white/15 font-medium' => request()->routeIs(str_replace('.index', '', $name).'*'),
                    ])>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                @csrf
                <button class="cursor-pointer text-sm text-stone-300 hover:text-white">Log out</button>
            </form>
        </div>
    </header>
@endauth
    <main class="mx-auto max-w-6xl space-y-6 px-4 py-6">
        @if (session('status'))
            <div role="status" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        {{ $slot }}
    </main>
@livewireScripts
</body>
</html>
