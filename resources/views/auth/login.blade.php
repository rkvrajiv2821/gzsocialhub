<x-layout title="Sign in">
    <div class="mx-auto mt-12 max-w-sm">
        <h1 class="heading mb-4 text-center">GLYMZO<span class="text-brand">.</span> Social Hub</h1>
        <form method="POST" action="{{ route('login') }}" class="card space-y-4">
            @csrf
            <label class="label">Email
                <input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </label>
            <label class="label">Password
                <input class="input" type="password" name="password" required autocomplete="current-password">
            </label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button class="btn btn-primary w-full">Sign in</button>
        </form>
    </div>
</x-layout>
