<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-zinc-900">Verify your email</h1>
        <p class="text-sm text-zinc-500 mt-1 leading-relaxed">
            Check your inbox for the verification link we just sent. Didn&rsquo;t receive it? Request a new one below.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 px-3.5 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">
            A new verification link has been sent to your email address.
        </div>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit"
                class="w-full py-2.5 px-4 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-sm font-semibold transition-colors">
                Resend verification email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="w-full py-2 px-4 rounded-lg border border-zinc-200 hover:bg-zinc-50 text-zinc-600 hover:text-zinc-900 text-sm font-medium transition-colors">
                Sign out
            </button>
        </form>
    </div>
</x-guest-layout>
