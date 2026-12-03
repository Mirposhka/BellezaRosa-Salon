<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-zinc-900">Confirm password</h1>
        <p class="text-sm text-zinc-500 mt-1 leading-relaxed">
            Please re-enter your password before continuing to this secure area.
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-5 px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-sm text-rose-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-zinc-700 mb-1.5">Password</label>
            <input id="password" type="password" name="password"
                placeholder="••••••••" required autofocus autocomplete="current-password"
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
        </div>

        <button type="submit"
            class="w-full py-2.5 px-4 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-sm font-semibold transition-colors">
            Confirm
        </button>
    </form>
</x-guest-layout>
