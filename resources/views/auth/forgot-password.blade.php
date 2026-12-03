<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-zinc-900">Reset your password</h1>
        <p class="text-sm text-zinc-500 mt-1 leading-relaxed">
            Enter the email address associated with your account and we&rsquo;ll send you a reset link.
        </p>
    </div>

    @if (session('status'))
        <div class="mb-5 px-3.5 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-sm text-rose-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-zinc-700 mb-1.5">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                placeholder="you@example.com" required autofocus autocomplete="email"
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
        </div>

        <button type="submit"
            class="w-full py-2.5 px-4 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-sm font-semibold transition-colors">
            Send reset link
        </button>
    </form>

    <p class="text-center text-sm text-zinc-500 mt-6 pt-5 border-t border-zinc-100">
        Remembered your password?
        <a href="{{ route('login') }}" class="font-semibold text-zinc-900 hover:text-[#9F1239] transition-colors">Sign in</a>
    </p>
</x-guest-layout>
