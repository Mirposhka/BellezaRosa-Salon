@php
    $categories = \App\Models\ServiceCategory::with(['services' => fn ($q) => $q->where('is_active', true)->orderBy('price_regular')])
        ->where('is_active', true)
        ->orderBy('display_order')
        ->get()
        ->filter(fn ($cat) => $cat->services->isNotEmpty())
        ->values();

    $totalServicesCount = $categories->sum(fn ($cat) => $cat->services->count());

    $stylists = \App\Models\Staff::with([
            'user',
            'schedules' => fn ($q) => $q->where('is_active', true),
        ])
        ->whereHas('user', fn ($q) => $q->where('is_active', true))
        ->get();

    $settings = \App\Models\SalonSetting::getSettings();
    $openFormatted = \Carbon\Carbon::parse($settings->opening_time ?? '09:00:00')->format('g:i A');
    $closeFormatted = \Carbon\Carbon::parse($settings->closing_time ?? '20:00:00')->format('g:i A');

    $dashboardUrl = auth()->check()
        ? (auth()->user()->isAdmin()
            ? route('dashboard.index')
            : (auth()->user()->isStaff() ? route('staff.dashboard') : route('customer.dashboard')))
        : route('login');

    $bookUrl = auth()->check()
        ? (auth()->user()->isAdmin()
            ? route('dashboard.appointments.create')
            : (auth()->user()->isStaff() ? route('staff.appointments') : route('customer.appointments.create')))
        : route('login');

    $dayAbbr = [
        'monday' => 'Mon', 'tuesday' => 'Tue', 'wednesday' => 'Wed',
        'thursday' => 'Thu', 'friday' => 'Fri', 'saturday' => 'Sat', 'sunday' => 'Sun',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>Belleza Rosa Salon — Hair, Nail &amp; Spa Studio · Davao City</title>
    <meta name="description" content="Contemporary hair, nail, and spa studio at 31 A Iñigo Street, Barangay 18-B, Davao City. Browse treatments, choose your stylist, and reserve online.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --br-canvas: #F7F5F0;
            --br-surface: #FFFFFF;
            --br-sand: #EFECE4;
            --br-border: #E5E1D8;
            --br-ink: #18181B;
            --br-muted: #57534E;
            --br-subtle: #8C857B;
            --br-rose: #9F1239;
            --br-rose-soft: #FDF2F4;
        }

        body.br-landing {
            background-color: var(--br-canvas);
            color: var(--br-ink);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }

        .br-serif {
            font-family: 'Playfair Display', Georgia, serif;
        }

        .br-eyebrow {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--br-rose);
        }

        .br-header {
            background: rgba(247, 245, 240, 0.86);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--br-border);
        }

        .br-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.8rem 1.5rem;
            border-radius: 9999px;
            background: var(--br-ink);
            color: #FFFFFF;
            font-size: 0.875rem;
            font-weight: 600;
            letter-spacing: -0.005em;
            transition: background-color 0.2s ease, opacity 0.2s ease;
        }

        .br-btn-primary:hover {
            background: #27272A;
        }

        .br-btn-ghost {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.8rem 1.4rem;
            border-radius: 9999px;
            border: 1px solid #D6D1C6;
            background: transparent;
            color: var(--br-ink);
            font-size: 0.875rem;
            font-weight: 600;
            transition: background-color 0.2s ease, border-color 0.2s ease;
        }

        .br-btn-ghost:hover {
            background: var(--br-surface);
            border-color: var(--br-ink);
        }

        .br-photo-frame {
            position: relative;
            overflow: hidden;
            border-radius: 1.25rem;
            background: var(--br-sand);
            border: 1px solid var(--br-border);
        }

        .br-photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.9s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .br-photo-frame:hover img {
            transform: scale(1.025);
        }

        .br-tab {
            padding: 0.5rem 1.1rem;
            border-radius: 9999px;
            font-size: 0.8125rem;
            font-weight: 500;
            color: var(--br-muted);
            border: 1px solid transparent;
            background: transparent;
            transition: all 0.2s ease;
            white-space: nowrap;
            cursor: pointer;
        }

        .br-tab:hover {
            color: var(--br-ink);
            background: rgba(255, 255, 255, 0.7);
        }

        .br-tab[aria-selected="true"] {
            background: var(--br-ink);
            color: #FFFFFF;
            border-color: var(--br-ink);
        }

        .br-menu-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.05rem 0.75rem;
            border-bottom: 1px solid #EFECE4;
            border-radius: 0.65rem;
            transition: background-color 0.18s ease;
        }

        .br-menu-row:last-child {
            border-bottom: 0;
        }

        .br-menu-row:hover {
            background: #FAF8F4;
        }

        .br-menu-row .br-row-arrow {
            opacity: 0;
            transform: translateX(-4px);
            transition: opacity 0.18s ease, transform 0.18s ease;
        }

        .br-menu-row:hover .br-row-arrow {
            opacity: 1;
            transform: translateX(0);
        }

        .br-stylist-card {
            background: var(--br-surface);
            border: 1px solid var(--br-border);
            border-radius: 1.125rem;
            padding: 1.5rem;
            transition: border-color 0.2s ease;
        }

        .br-stylist-card:hover {
            border-color: #C7C1B5;
        }

        .br-reveal {
            opacity: 0;
            transform: translateY(14px);
            transition: opacity 0.7s cubic-bezier(0.22, 1, 0.36, 1), transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .br-reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        @media (prefers-reduced-motion: reduce) {
            .br-reveal {
                opacity: 1;
                transform: none;
                transition: none;
            }
            .br-photo-frame img {
                transition: none;
            }
        }
    </style>
</head>

<body class="br-landing antialiased pb-20 md:pb-0">
    <!-- Sticky Header -->
    <header class="br-header sticky top-0 z-40">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 h-16 sm:h-[72px] flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5 shrink-0">
                <img src="{{ asset('images/logo.png') }}" alt="Belleza Rosa" class="h-8 w-auto">
                <span class="br-serif text-xl font-semibold tracking-tight text-zinc-900">Belleza Rosa</span>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-[13.5px] font-medium text-stone-600" aria-label="Primary">
                <a href="#experience" class="hover:text-zinc-900 transition-colors">Experience</a>
                <a href="#services" class="hover:text-zinc-900 transition-colors">Services</a>
                @if ($stylists->isNotEmpty())
                    <a href="#stylists" class="hover:text-zinc-900 transition-colors">Stylists</a>
                @endif
                <a href="#visit" class="hover:text-zinc-900 transition-colors">Visit</a>
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    <a href="{{ $dashboardUrl }}"
                        class="text-sm font-medium text-stone-700 hover:text-zinc-900 px-3 py-2 transition-colors">
                        Dashboard
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                            class="px-4 py-2 rounded-full border border-stone-300 bg-white hover:border-zinc-900 text-xs font-semibold text-zinc-800 transition-colors">
                            Sign out
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                        class="hidden sm:inline-block text-sm font-medium text-stone-700 hover:text-zinc-900 px-3 py-2 transition-colors">
                        Sign in
                    </a>
                    <a href="{{ route('register') }}" class="br-btn-primary !py-2.5 !px-5 !text-xs sm:!text-sm">
                        Reserve now
                    </a>
                @endauth

                <button type="button" id="mobileMenuBtn"
                    class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-full border border-stone-300 bg-white text-zinc-800"
                    aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu">
                    <i class="fas fa-bars text-xs"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div id="mobileMenu" class="hidden md:hidden border-t border-[#E5E1D8] bg-[#F7F5F0] px-5 py-4 space-y-1">
            <a href="#experience" class="block py-2.5 text-sm font-medium text-stone-700 hover:text-zinc-900">Experience</a>
            <a href="#services" class="block py-2.5 text-sm font-medium text-stone-700 hover:text-zinc-900">Services</a>
            @if ($stylists->isNotEmpty())
                <a href="#stylists" class="block py-2.5 text-sm font-medium text-stone-700 hover:text-zinc-900">Stylists</a>
            @endif
            <a href="#visit" class="block py-2.5 text-sm font-medium text-stone-700 hover:text-zinc-900">Hours &amp; Location</a>
            @guest
                <div class="pt-3 mt-2 border-t border-[#E5E1D8] flex items-center gap-3">
                    <a href="{{ route('login') }}" class="br-btn-ghost flex-1 !py-2.5 text-center">Sign in</a>
                    <a href="{{ route('register') }}" class="br-btn-primary flex-1 !py-2.5 text-center">Reserve</a>
                </div>
            @endguest
        </div>
    </header>

    <!-- Editorial Hero -->
    <section class="relative pt-10 pb-16 sm:pt-14 sm:pb-24 lg:pt-20 lg:pb-28">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <div class="lg:col-span-6 space-y-7">
                <div class="inline-flex items-center gap-2.5">
                    <span class="w-6 h-px bg-[#9F1239]" aria-hidden="true"></span>
                    <span class="br-eyebrow">31 A Iñigo St &middot; Barangay 18-B, Davao City</span>
                </div>

                <h1 class="br-serif text-[2.6rem] sm:text-5xl lg:text-[3.65rem] font-medium text-zinc-900 leading-[1.08] tracking-[-0.02em]">
                    Hair, nail &amp; spa care,
                    <em class="italic font-normal text-[#9F1239]">unhurried.</em>
                </h1>

                <p class="text-base sm:text-[1.0625rem] text-stone-600 leading-relaxed max-w-md">
                    A quiet modern studio for precision cuts, restorative hair treatments, and calm spa rituals — booked online with the stylist you trust.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ $bookUrl }}" class="br-btn-primary">
                        <span>Book an appointment</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                    <a href="#services" class="br-btn-ghost">
                        View service menu
                    </a>
                </div>

                <!-- Real Studio Facts Strip -->
                <div class="pt-7 border-t border-[#E5E1D8] grid grid-cols-3 gap-4 max-w-md">
                    <div>
                        <p class="text-[11px] uppercase tracking-[0.12em] text-stone-400 font-semibold">Hours</p>
                        <p class="text-xs sm:text-sm font-semibold text-zinc-900 mt-1 tabular-nums">{{ $openFormatted }} – {{ $closeFormatted }}</p>
                        <p class="text-[11px] text-stone-500 mt-0.5">Mon – Sat</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-[0.12em] text-stone-400 font-semibold">Menu</p>
                        <p class="text-xs sm:text-sm font-semibold text-zinc-900 mt-1 tabular-nums">{{ $totalServicesCount }} Treatments</p>
                        <p class="text-[11px] text-stone-500 mt-0.5">{{ $categories->count() }} categories</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-[0.12em] text-stone-400 font-semibold">Studio</p>
                        <p class="text-xs sm:text-sm font-semibold text-zinc-900 mt-1 tabular-nums">{{ $stylists->count() }} Specialists</p>
                        <p class="text-[11px] text-stone-500 mt-0.5">Walk-ins welcome</p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="br-photo-frame aspect-[4/3] shadow-sm">
                    <img src="{{ asset('images/landing/hero-salon.jpg') }}"
                        alt="Sunlit interior of Belleza Rosa Salon with arched brass mirrors and natural oak stations"
                        loading="eager">
                    <div class="absolute inset-x-4 bottom-4 sm:inset-x-5 sm:bottom-5 flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-white/90 backdrop-blur-md border border-white/60">
                        <div class="min-w-0">
                            <p class="text-[11px] uppercase tracking-[0.12em] text-stone-500 font-semibold">Now Accepting Bookings</p>
                            <p class="text-xs sm:text-sm font-semibold text-zinc-900 truncate">31 A Iñigo St, Brgy. 18-B, Davao City</p>
                        </div>
                        <a href="{{ $bookUrl }}"
                            class="shrink-0 w-9 h-9 rounded-full bg-zinc-900 hover:bg-[#9F1239] text-white inline-flex items-center justify-center transition-colors"
                            aria-label="Reserve an appointment">
                            <i class="fas fa-arrow-up-right-from-square text-[11px]"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Editorial Craft & Sanctuary Spread -->
    <section id="experience" class="py-16 sm:py-24 bg-white border-y border-[#E5E1D8]">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                <!-- Asymmetric Editorial Collage -->
                <div class="lg:col-span-6 grid grid-cols-12 gap-4 items-end br-reveal">
                    <div class="col-span-7">
                        <div class="br-photo-frame aspect-[3/4]">
                            <img src="{{ asset('images/landing/ritual-hair.jpg') }}"
                                alt="Stylist finishing glossy natural waves in sunlit studio"
                                loading="lazy">
                        </div>
                    </div>
                    <div class="col-span-5 space-y-4">
                        <div class="br-photo-frame aspect-[4/3]">
                            <img src="{{ asset('images/landing/ritual-spa.jpg') }}"
                                alt="Botanical oils, rolled cotton towels, and warm stones on travertine tray"
                                loading="lazy">
                        </div>
                        <div class="rounded-2xl bg-[#F7F5F0] border border-[#E5E1D8] p-4 sm:p-5">
                            <p class="br-serif italic text-base sm:text-lg text-zinc-900 leading-snug">
                                &ldquo;Thoughtful care, transparent pricing, zero rush.&rdquo;
                            </p>
                            <p class="text-[11px] uppercase tracking-[0.12em] text-stone-500 font-semibold mt-2.5">
                                Belleza Rosa Standard
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 3 Quiet Craft Pillars -->
                <div class="lg:col-span-6 space-y-8 br-reveal">
                    <div>
                        <p class="br-eyebrow mb-2.5">The Experience</p>
                        <h2 class="br-serif text-3xl sm:text-4xl font-medium text-zinc-900 leading-[1.15]">
                            Crafted for calm, designed around <em class="italic font-normal">your time.</em>
                        </h2>
                    </div>

                    <div class="divide-y divide-[#EFECE4] border-y border-[#EFECE4]">
                        <div class="py-5 flex gap-5">
                            <span class="text-xs font-semibold text-[#9F1239] tabular-nums pt-1">01</span>
                            <div>
                                <h3 class="text-base font-semibold text-zinc-900">Tailored Hair Artistry</h3>
                                <p class="text-sm text-stone-600 mt-1 leading-relaxed">
                                    Precision cuts, color, rebonding, and keratin treatments matched to your hair texture with regular and premium product tiers.
                                </p>
                            </div>
                        </div>

                        <div class="py-5 flex gap-5">
                            <span class="text-xs font-semibold text-[#9F1239] tabular-nums pt-1">02</span>
                            <div>
                                <h3 class="text-base font-semibold text-zinc-900">Restorative Nail &amp; Spa Rituals</h3>
                                <p class="text-sm text-stone-600 mt-1 leading-relaxed">
                                    Unrushed manicures, gel work, and soothing hand and foot spa treatments in a quiet, sanitized studio setting.
                                </p>
                            </div>
                        </div>

                        <div class="py-5 flex gap-5">
                            <span class="text-xs font-semibold text-[#9F1239] tabular-nums pt-1">03</span>
                            <div>
                                <h3 class="text-base font-semibold text-zinc-900">Live Schedule &amp; Stylist Selection</h3>
                                <p class="text-sm text-stone-600 mt-1 leading-relaxed">
                                    See real-time open slots for your preferred specialist, combine add-on services, and manage bookings anytime from your phone.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Interactive Live Service Menu -->
    <section id="services" class="py-16 sm:py-24">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10 br-reveal">
                <div class="max-w-lg">
                    <p class="br-eyebrow mb-2.5">Service Menu</p>
                    <h2 class="br-serif text-3xl sm:text-4xl font-medium text-zinc-900 leading-tight">
                        Treatments &amp; transparent pricing
                    </h2>
                    <p class="text-sm text-stone-600 mt-2">
                        All prices are shown upfront in PHP. Select any treatment to reserve your preferred time slot.
                    </p>
                </div>

                @if ($categories->count() > 1)
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1" role="tablist" aria-label="Service categories">
                        <button type="button" class="br-tab" role="tab" aria-selected="true" data-filter="all">
                            All
                        </button>
                        @foreach ($categories as $category)
                            <button type="button" class="br-tab" role="tab" aria-selected="false" data-filter="cat-{{ $category->id }}">
                                {{ $category->name }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($categories->isNotEmpty())
                <div class="space-y-8" id="serviceMenuGrid">
                    @foreach ($categories as $category)
                        <div class="service-category-panel bg-white rounded-2xl border border-[#E5E1D8] p-6 sm:p-8 br-reveal"
                            data-category="cat-{{ $category->id }}">
                            <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-2 pb-5 mb-2 border-b border-[#EFECE4]">
                                <div>
                                    <h3 class="br-serif text-2xl font-medium text-zinc-900">{{ $category->name }}</h3>
                                    @if ($category->description)
                                        <p class="text-xs sm:text-sm text-stone-500 mt-1">{{ $category->description }}</p>
                                    @endif
                                </div>
                                <span class="text-xs font-medium text-stone-400 tabular-nums">
                                    {{ $category->services->count() }} {{ \Illuminate\Support\Str::plural('treatment', $category->services->count()) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 md:gap-x-10">
                                @foreach ($category->services as $service)
                                    <a href="{{ $bookUrl }}" class="br-menu-row group">
                                        <div class="min-w-0 pr-3">
                                            <div class="flex items-center gap-2">
                                                <span class="text-sm font-semibold text-zinc-900 group-hover:text-[#9F1239] transition-colors truncate">
                                                    {{ $service->name }}
                                                </span>
                                                <i class="fas fa-arrow-right text-[10px] text-[#9F1239] br-row-arrow"></i>
                                            </div>
                                            <p class="text-xs text-stone-500 mt-0.5 tabular-nums">
                                                {{ $service->duration_minutes }} min
                                                @if ($service->is_premium && $service->price_premium)
                                                    &middot; Premium ₱{{ number_format($service->price_premium, 0) }}
                                                @endif
                                            </p>
                                        </div>
                                        <span class="text-sm font-semibold text-zinc-900 tabular-nums shrink-0">
                                            ₱{{ number_format($service->price_regular, 0) }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white rounded-2xl border border-[#E5E1D8] p-12 text-center">
                    <p class="br-serif text-xl text-zinc-900">Full menu available inside booking</p>
                    <p class="text-sm text-stone-500 mt-1.5">Sign in to browse hair, nail, and spa services with live availability.</p>
                    <a href="{{ $bookUrl }}" class="br-btn-primary mt-5">Reserve an appointment</a>
                </div>
            @endif
        </div>
    </section>

    <!-- Live Stylists / Artisans Spotlight -->
    @if ($stylists->isNotEmpty())
        <section id="stylists" class="py-16 sm:py-24 bg-white border-t border-[#E5E1D8]">
            <div class="max-w-6xl mx-auto px-5 sm:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10 br-reveal">
                    <div>
                        <p class="br-eyebrow mb-2.5">Our Specialists</p>
                        <h2 class="br-serif text-3xl sm:text-4xl font-medium text-zinc-900">
                            Meet the hands behind the craft
                        </h2>
                    </div>
                    <a href="{{ $bookUrl }}" class="text-sm font-semibold text-zinc-900 hover:text-[#9F1239] transition-colors">
                        Check live availability &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach ($stylists as $stylist)
                        @php
                            $fullName = $stylist->user->full_name ?? 'Stylist';
                            $firstName = explode(' ', trim($fullName))[0];
                            $initials = collect(explode(' ', trim($fullName)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                                ->implode('');
                            $days = $stylist->schedules
                                ->pluck('day_of_week')
                                ->unique()
                                ->map(fn ($d) => $dayAbbr[strtolower($d)] ?? ucfirst($d))
                                ->values();
                        @endphp
                        <div class="br-stylist-card flex flex-col justify-between gap-6 br-reveal">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-full flex items-center justify-center text-sm font-semibold text-white shrink-0"
                                    style="background-color: {{ $stylist->color_code ?: '#18181B' }};">
                                    {{ $initials ?: 'BR' }}
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base font-semibold text-zinc-900 truncate">{{ $fullName }}</h3>
                                    <p class="text-xs font-medium text-[#9F1239] mt-0.5">
                                        {{ $stylist->formatted_specialty }} Specialist
                                    </p>
                                    @if ($days->isNotEmpty())
                                        <p class="text-xs text-stone-500 mt-2">
                                            {{ $days->count() === 7 ? 'Available daily' : $days->implode(' · ') }}
                                        </p>
                                    @else
                                        <p class="text-xs text-stone-500 mt-2">By appointment</p>
                                    @endif
                                </div>
                            </div>

                            <div class="pt-4 border-t border-[#EFECE4] flex items-center justify-between">
                                <span class="text-[11px] uppercase tracking-[0.12em] text-stone-400 font-semibold">
                                    Accepting Clients
                                </span>
                                <a href="{{ $bookUrl }}"
                                    class="text-xs font-semibold text-zinc-900 hover:text-[#9F1239] transition-colors">
                                    Book with {{ $firstName }} &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Simple 3-Step Booking Clarity + Quiet Luxury CTA Banner -->
    <section class="py-16 sm:py-24">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 space-y-12">
            <!-- 3 Steps -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 br-reveal">
                <div class="bg-white rounded-2xl border border-[#E5E1D8] p-6">
                    <span class="text-xs font-semibold text-[#9F1239] tabular-nums">STEP 01</span>
                    <h3 class="text-base font-semibold text-zinc-900 mt-2">Choose your treatment</h3>
                    <p class="text-sm text-stone-600 mt-1.5 leading-relaxed">Pick a primary service, select regular or premium tier, and include any add-ons.</p>
                </div>
                <div class="bg-white rounded-2xl border border-[#E5E1D8] p-6">
                    <span class="text-xs font-semibold text-[#9F1239] tabular-nums">STEP 02</span>
                    <h3 class="text-base font-semibold text-zinc-900 mt-2">Select stylist &amp; time</h3>
                    <p class="text-sm text-stone-600 mt-1.5 leading-relaxed">Only open, conflict-free time slots within your stylist&rsquo;s live schedule appear.</p>
                </div>
                <div class="bg-white rounded-2xl border border-[#E5E1D8] p-6">
                    <span class="text-xs font-semibold text-[#9F1239] tabular-nums">STEP 03</span>
                    <h3 class="text-base font-semibold text-zinc-900 mt-2">Arrive &amp; unwind</h3>
                    <p class="text-sm text-stone-600 mt-1.5 leading-relaxed">Track booking updates, message the studio directly, or reschedule effortlessly.</p>
                </div>
            </div>

            <!-- Dark Editorial Closing Band -->
            <div class="rounded-3xl bg-[#18181B] text-white px-7 py-12 sm:px-14 sm:py-16 flex flex-col lg:flex-row lg:items-center justify-between gap-8 br-reveal">
                <div class="max-w-xl">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-rose-300 mb-3">
                        Online Reservations
                    </p>
                    <h2 class="br-serif text-3xl sm:text-4xl font-medium text-white leading-[1.15]">
                        Reserve your chair in under a <em class="italic font-normal text-rose-200">minute.</em>
                    </h2>
                    <p class="text-sm text-zinc-400 mt-3 leading-relaxed">
                        Book up to {{ $settings->max_days_book_ahead ?? 60 }} days ahead, with free cancellation up to {{ $settings->cancel_cutoff_hours ?? 2 }} hours before your visit.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ $bookUrl }}"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-white hover:bg-[#F7F5F0] text-zinc-900 text-sm font-semibold transition-colors">
                        <span>Book an appointment</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                    @guest
                        <a href="{{ route('register') }}"
                            class="inline-flex items-center justify-center px-5 py-3.5 rounded-full border border-zinc-700 hover:border-zinc-500 text-zinc-200 text-sm font-medium transition-colors">
                            Create account
                        </a>
                    @endguest
                </div>
            </div>
        </div>
    </section>

    <!-- Visit & Hours -->
    <section id="visit" class="py-14 sm:py-16 bg-white border-t border-[#E5E1D8]">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <div>
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo.png') }}" alt="Belleza Rosa" class="h-7 w-auto">
                    <span class="br-serif text-lg font-semibold text-zinc-900">Belleza Rosa</span>
                </a>
                <p class="text-xs text-stone-500 mt-3 leading-relaxed max-w-xs">
                    Contemporary hair, nail, and spa studio offering unhurried care and effortless online booking in Davao City.
                </p>
            </div>

            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400 mb-2.5">Location</p>
                <p class="text-sm font-semibold text-zinc-900">31 A Iñigo Street, Barangay 18-B</p>
                <p class="text-sm text-stone-600 mt-0.5">Davao City, 8000, Philippines</p>
                <a href="https://www.google.com/maps/search/?api=1&query=7.085690021514893,125.61447143554688"
                    target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#9F1239] hover:text-zinc-900 mt-2.5 transition-colors">
                    <span>Get directions</span>
                    <i class="fas fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400 mb-2.5">Studio Hours</p>
                <p class="text-sm font-semibold text-zinc-900">Monday – Saturday</p>
                <p class="text-sm text-stone-600 mt-0.5 tabular-nums">{{ $openFormatted }} – {{ $closeFormatted }}</p>
            </div>

            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-400 mb-2.5">Contact</p>
                <p class="text-sm font-semibold text-zinc-900 tabular-nums">(02) 8123-4567</p>
                <p class="text-sm text-stone-600 mt-0.5">bellezarosa@gmail.com</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="border-t border-[#E5E1D8] bg-[#F7F5F0]">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-stone-500">
            <span>&copy; {{ date('Y') }} Belleza Rosa Salon. All rights reserved.</span>
            <div class="flex items-center gap-6">
                <a href="{{ route('privacy') }}" class="hover:text-zinc-900 transition-colors">Privacy Policy</a>
                <a href="{{ route('terms') }}" class="hover:text-zinc-900 transition-colors">Terms</a>
                <a href="https://www.facebook.com/bellezarosasalon" target="_blank" rel="noopener noreferrer"
                    class="hover:text-zinc-900 transition-colors inline-flex items-center gap-1.5">
                    <i class="fab fa-facebook-f text-[11px]"></i> Facebook
                </a>
            </div>
        </div>
    </footer>

    <!-- Sticky Mobile Booking Bar -->
    <div class="md:hidden fixed inset-x-0 bottom-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E5E1D8] px-4 py-3 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-zinc-900 truncate">Belleza Rosa Salon</p>
            <p class="text-[11px] text-stone-500 tabular-nums">Mon – Sat &middot; {{ $openFormatted }} – {{ $closeFormatted }}</p>
        </div>
        <a href="{{ $bookUrl }}" class="br-btn-primary !py-2.5 !px-5 !text-xs shrink-0">
            Book now
        </a>
    </div>

    <script>
        // Mobile menu toggle
        const menuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        if (menuBtn && mobileMenu) {
            menuBtn.addEventListener('click', () => {
                const isOpen = !mobileMenu.classList.toggle('hidden');
                menuBtn.setAttribute('aria-expanded', String(isOpen));
            });
            mobileMenu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    mobileMenu.classList.add('hidden');
                    menuBtn.setAttribute('aria-expanded', 'false');
                });
            });
        }

        // Interactive service category filter tabs
        const tabs = document.querySelectorAll('[role="tab"][data-filter]');
        const panels = document.querySelectorAll('.service-category-panel');
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const target = tab.dataset.filter;
                tabs.forEach(t => t.setAttribute('aria-selected', String(t === tab)));
                panels.forEach(panel => {
                    panel.classList.toggle('hidden', target !== 'all' && panel.dataset.category !== target);
                });
            });
        });

        // Calm scroll reveal
        const reveals = document.querySelectorAll('.br-reveal');
        if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });
            reveals.forEach(el => observer.observe(el));
        } else {
            reveals.forEach(el => el.classList.add('is-visible'));
        }
    </script>
</body>

</html>
