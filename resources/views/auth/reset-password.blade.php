<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-zinc-900">Choose a new password</h1>
        <p class="text-sm text-zinc-500 mt-1 leading-relaxed">
            Enter your email and pick a new password for your Belleza Rosa account.
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-5 px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-sm text-rose-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-medium text-zinc-700 mb-1.5">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}"
                placeholder="you@example.com" required autofocus autocomplete="username"
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-zinc-700 mb-1.5">New password</label>
            <input id="password" type="password" name="password"
                placeholder="••••••••" required autocomplete="new-password"
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-zinc-700 mb-1.5">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                placeholder="••••••••" required autocomplete="new-password"
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
        </div>

        <button type="submit"
            class="w-full py-2.5 px-4 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-sm font-semibold transition-colors">
            Update password
        </button>
    </form>
</x-guest-layout>
