<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>Sign in — Belleza Rosa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F7F7F5] text-zinc-900 flex flex-col justify-center px-4 py-12 antialiased">
    <div class="w-full max-w-sm mx-auto">
        <div class="mb-6">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-500 hover:text-zinc-900 transition-colors">
                &larr; Back to home
            </a>
        </div>

        <a href="{{ route('landing') }}" class="flex items-center justify-center gap-2.5 mb-8">
            <img src="{{ asset('images/logo.png') }}" alt="Belleza Rosa" class="h-8 w-auto">
            <span class="font-display text-2xl font-semibold text-zinc-900">Belleza Rosa</span>
        </a>

        <div class="bg-white rounded-xl border border-zinc-200 p-7">
            <div class="mb-6">
                <h1 class="text-lg font-semibold text-zinc-900">Sign in</h1>
                <p class="text-sm text-zinc-500 mt-1">Enter your username and password to continue.</p>
            </div>

            @if ($errors->any())
                <div class="mb-5 px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-sm text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="block text-sm font-medium text-zinc-700 mb-1.5">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}"
                        placeholder="e.g. johnsmith" required autofocus autocomplete="username"
                        class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-sm font-medium text-zinc-700">Password</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-xs font-medium text-zinc-500 hover:text-zinc-900">
                                Forgot password?
                            </a>
                        @endif
                    </div>
                    <input type="password" id="password" name="password"
                        placeholder="••••••••" required autocomplete="current-password"
                        class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
                </div>

                <button type="submit"
                    class="w-full py-2.5 px-4 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-sm font-semibold transition-colors">
                    Sign in
                </button>
            </form>
        </div>

        <p class="text-center text-sm text-zinc-500 mt-6">
            New to Belleza Rosa?
            <a href="{{ route('register') }}" class="font-semibold text-zinc-900 hover:text-[#9F1239] transition-colors">Create an account</a>
        </p>
    </div>
</body>

</html>
