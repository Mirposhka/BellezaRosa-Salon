<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <title>{{ $title ?? 'Belleza Rosa Salon' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F7F5F0] text-zinc-900 flex flex-col justify-center px-4 py-12 antialiased">
    <div class="w-full max-w-sm mx-auto">
        <div class="mb-6">
            <a href="{{ auth()->check() ? route('home') : route('login') }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-500 hover:text-zinc-900 transition-colors">
                &larr; {{ auth()->check() ? 'Back to dashboard' : 'Back to sign in' }}
            </a>
        </div>

        <a href="{{ route('landing') }}" class="flex items-center justify-center gap-2.5 mb-8">
            <img src="{{ asset('images/logo.png') }}" alt="Belleza Rosa" class="h-8 w-auto">
            <span class="font-display text-2xl font-semibold text-zinc-900">Belleza Rosa</span>
        </a>

        <div class="bg-white rounded-xl border border-zinc-200 p-7">
            {{ $slot }}
        </div>

        <p class="text-center text-xs text-zinc-400 mt-6">
            &copy; {{ date('Y') }} Belleza Rosa Salon &middot; Davao City
        </p>
    </div>

    @if (session()->has('toast'))
        <x-toast :type="session('toast.type', 'success')" :message="session('toast.message')" :duration="session('toast.duration', 5000)" />
    @endif
    @stack('scripts')
</body>

</html>
