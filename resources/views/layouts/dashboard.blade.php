<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>@yield('title', 'Dashboard — Belleza Rosa')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="antialiased">
    <div id="sidebarOverlay" class="sidebar-overlay hidden" onclick="closeSidebar()" aria-hidden="true"></div>

    <aside id="sidebar" class="sidebar" aria-label="Sidebar navigation">
        <div class="h-[58px] px-4 border-b border-zinc-200 flex items-center justify-between shrink-0">
            <a href="{{ route('dashboard.index') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo.png') }}" alt="Belleza Rosa" class="h-7 w-auto">
                <span class="font-display text-lg font-semibold text-zinc-900 tracking-tight">Belleza Rosa</span>
            </a>
            <button type="button" class="lg:hidden text-zinc-500 hover:text-zinc-900 p-1.5 rounded-md"
                onclick="closeSidebar()" aria-label="Close sidebar">
                <i class="fas fa-xmark"></i>
            </button>
        </div>

        <nav class="flex-1 py-2">
            <div class="sidebar-section-label">Operations</div>
            <a class="nav-item {{ request()->is('dashboard') ? 'active' : '' }}" href="{{ route('dashboard.index') }}">
                <i class="fas fa-th-large"></i>
                <span>Overview</span>
            </a>
            <a class="nav-item {{ request()->is('dashboard/appointments*') ? 'active' : '' }}" href="{{ route('dashboard.appointments.index') }}">
                <i class="fas fa-calendar-check"></i>
                <span class="flex-1">Appointments</span>
                @php
                    $todayAppointmentsBadge = \App\Models\Appointment::whereDate('start_datetime', today())
                        ->whereNotIn('status', ['cancelled', 'failed', 'no_show'])
                        ->count();
                @endphp
                @if ($todayAppointmentsBadge > 0)
                    <span class="px-1.5 py-0.5 text-[11px] font-semibold rounded-md bg-zinc-200 text-zinc-800 tabular-nums">
                        {{ $todayAppointmentsBadge }}
                    </span>
                @endif
            </a>
            <a class="nav-item {{ request()->is('messages*') ? 'active' : '' }}" href="{{ route('messages.index') }}">
                <i class="fas fa-comments"></i>
                <span class="flex-1">Messages</span>
                @if (auth()->user()->unread_messages_count > 0)
                    <span class="px-1.5 py-0.5 text-[11px] font-semibold rounded-md bg-rose-100 text-rose-800 tabular-nums">
                        {{ auth()->user()->unread_messages_count }}
                    </span>
                @endif
            </a>

            <div class="sidebar-section-label">Finance</div>
            <a class="nav-item {{ request()->is('dashboard/payments*') ? 'active' : '' }}" href="{{ route('dashboard.payments.index') }}">
                <i class="fas fa-credit-card"></i>
                <span>Payments</span>
            </a>
            <a class="nav-item {{ request()->is('dashboard/commissions*') ? 'active' : '' }}" href="{{ route('dashboard.commissions.index') }}">
                <i class="fas fa-hand-holding-usd"></i>
                <span>Commissions</span>
            </a>
            <a class="nav-item {{ request()->is('dashboard/reports*') ? 'active' : '' }}" href="{{ route('dashboard.reports.index') }}">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>

            <div class="sidebar-section-label">Catalog &amp; Team</div>
            <a class="nav-item {{ request()->is('dashboard/services*') ? 'active' : '' }}" href="{{ route('dashboard.services.index') }}">
                <i class="fas fa-spa"></i>
                <span>Services</span>
            </a>
            <a class="nav-item {{ request()->is('dashboard/inventory*') ? 'active' : '' }}" href="{{ route('dashboard.inventory.index') }}">
                <i class="fas fa-boxes"></i>
                <span>Inventory</span>
            </a>
            <a class="nav-item {{ request()->is('dashboard/users*') ? 'active' : '' }}" href="{{ route('dashboard.users.index') }}">
                <i class="fas fa-users"></i>
                <span>Staff</span>
            </a>
            <a class="nav-item {{ request()->is('dashboard/settings*') ? 'active' : '' }}" href="{{ route('dashboard.settings.index') }}">
                <i class="fas fa-sliders-h"></i>
                <span>Settings</span>
            </a>
        </nav>

        <div class="p-3 border-t border-zinc-200">
            <a href="{{ route('profile.edit') }}"
                class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg hover:bg-zinc-100 transition-colors {{ request()->is('profile*') ? 'bg-zinc-100' : '' }}">
                <div class="w-8 h-8 rounded-full bg-zinc-900 text-white font-semibold text-xs flex items-center justify-center shrink-0">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-zinc-900 truncate">{{ auth()->user()->full_name }}</p>
                    <p class="text-xs text-zinc-500 capitalize">{{ auth()->user()->role }}</p>
                </div>
            </a>
            <button type="button" onclick="confirmLogout()"
                class="mt-1 w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-medium text-zinc-600 hover:text-rose-700 hover:bg-rose-50 transition-colors">
                <i class="fas fa-sign-out-alt w-4 text-center"></i>
                <span>Sign out</span>
            </button>
        </div>
    </aside>

    <div class="main-shell">
        <header class="topbar">
            <div class="flex items-center gap-3">
                <button type="button"
                    class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border border-zinc-200 text-zinc-700 hover:bg-zinc-100"
                    onclick="openSidebar()" aria-label="Open sidebar">
                    <i class="fas fa-bars text-sm"></i>
                </button>
                <span class="text-sm font-semibold text-zinc-900">@yield('title', 'Dashboard')</span>
                <span class="hidden sm:inline text-zinc-300">/</span>
                <span class="hidden sm:inline text-xs text-zinc-500">{{ now()->format('D, M j, Y') }}</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard.appointments.create') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                    <i class="fas fa-plus text-[10px]"></i>
                    <span>New Booking</span>
                </a>
                <a href="{{ route('notifications.index') }}"
                    class="relative inline-flex items-center justify-center w-8 h-8 rounded-lg text-zinc-500 hover:text-zinc-900 hover:bg-zinc-100 transition-colors"
                    title="Notifications">
                    <i class="fas fa-bell text-sm"></i>
                    @if (auth()->user()->unread_notifications_count > 0)
                        <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                    @endif
                </a>
            </div>
        </header>

        <main class="main-content">
            <div class="mx-auto w-full" style="max-width: var(--content-max);">
                @yield('content')
            </div>
        </main>
    </div>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
        @csrf
    </form>

    <div id="toast-container" class="fixed bottom-4 right-4 z-50 space-y-2">
        @if (session('success'))
            <x-toast type="success" :message="session('success')" />
        @endif
        @if (session('error'))
            <x-toast type="error" :message="session('error')" />
        @endif
        @if ($errors->any())
            @foreach ($errors->all() as $error)
                <x-toast type="error" :message="$error" />
            @endforeach
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function openSidebar() {
            document.getElementById('sidebar')?.classList.add('open');
            document.getElementById('sidebarOverlay')?.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
        function closeSidebar() {
            document.getElementById('sidebar')?.classList.remove('open');
            document.getElementById('sidebarOverlay')?.classList.add('hidden');
            document.body.style.overflow = '';
        }
        window.addEventListener('resize', () => {
            if (window.innerWidth > 1024) closeSidebar();
        });
        async function confirmLogout() {
            const result = await Swal.fire({
                title: 'Sign out?',
                text: 'You will need to sign in again to access your workspace.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#18181B',
                cancelButtonColor: '#71717A',
                confirmButtonText: 'Sign out',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            });
            if (result.isConfirmed) document.getElementById('logout-form').submit();
        }
    </script>

    @stack('scripts')
</body>

</html>
