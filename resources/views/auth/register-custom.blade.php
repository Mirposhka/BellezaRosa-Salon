<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>Create account — Belleza Rosa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F7F7F5] text-zinc-900 flex flex-col justify-center px-4 py-10 antialiased">
    <div class="w-full max-w-lg mx-auto">
        <div class="mb-5">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-500 hover:text-zinc-900 transition-colors">
                &larr; Back to home
            </a>
        </div>

        <a href="{{ route('landing') }}" class="flex items-center justify-center gap-2.5 mb-7">
            <img src="{{ asset('images/logo.png') }}" alt="Belleza Rosa" class="h-8 w-auto">
            <span class="font-display text-2xl font-semibold text-zinc-900">Belleza Rosa</span>
        </a>

        <div class="bg-white rounded-xl border border-zinc-200 p-7">
            <div class="mb-6">
                <h1 class="text-lg font-semibold text-zinc-900">Create your account</h1>
                <p class="text-sm text-zinc-500 mt-1">Book and manage your appointments at Belleza Rosa.</p>
            </div>

            @if ($errors->any())
                <div class="mb-5 px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-sm text-rose-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="full_name" class="block text-sm font-medium text-zinc-700 mb-1.5">Full name</label>
                        <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}"
                            placeholder="Maria Santos" required
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
                    </div>

                    <div>
                        <label for="username" class="block text-sm font-medium text-zinc-700 mb-1.5">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}"
                            placeholder="mariasantos" required
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block text-sm font-medium text-zinc-700 mb-1.5">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            placeholder="maria@example.com" required
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-zinc-700 mb-1.5">Phone number</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                            placeholder="09171234567" required
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="gender" class="block text-sm font-medium text-zinc-700 mb-1.5">Gender</label>
                        <select id="gender" name="gender" required
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900">
                            <option value="" disabled {{ old('gender') ? '' : 'selected' }}>Select gender</option>
                            <option value="female" @selected(old('gender') === 'female')>Female</option>
                            <option value="male" @selected(old('gender') === 'male')>Male</option>
                            <option value="other" @selected(old('gender') === 'other')>Other</option>
                            <option value="prefer_not_to_say" @selected(old('gender') === 'prefer_not_to_say')>Prefer not to say</option>
                        </select>
                    </div>

                    <div>
                        <label for="birth_date" class="block text-sm font-medium text-zinc-700 mb-1.5">Date of birth</label>
                        <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date') }}"
                            max="{{ \Carbon\Carbon::today()->format('Y-m-d') }}" required
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-zinc-700 mb-1.5">Password</label>
                        <input type="password" id="password" name="password" placeholder="Min. 8 characters" required
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-zinc-700 mb-1.5">Confirm password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Repeat password" required
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-zinc-300 bg-white text-zinc-900 placeholder-zinc-400">
                    </div>
                </div>

                <button type="submit"
                    class="w-full py-2.5 px-4 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-sm font-semibold transition-colors">
                    Create account
                </button>
            </form>
        </div>

        <p class="text-center text-sm text-zinc-500 mt-6">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-zinc-900 hover:text-[#9F1239] transition-colors">Sign in</a>
        </p>
    </div>
</body>

</html>
