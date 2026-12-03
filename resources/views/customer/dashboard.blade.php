@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8 max-w-7xl">
    <div class="flex flex-col md:flex-row gap-8">
        <!-- Sidebar -->
        @include('customer.partials.sidebar')

        <!-- Main Content -->
        <div class="flex-1 min-w-0">
            <!-- Header -->
            <div class="bg-white rounded-xl border border-zinc-200 p-6 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-semibold text-zinc-900">Hello, {{ auth()->user()->full_name ?? auth()->user()->name }}</h1>
                    <p class="text-sm text-zinc-500 mt-1">Manage your upcoming visits or book a new appointment.</p>
                </div>
                <a href="{{ route('customer.staff') }}" 
                   class="inline-flex items-center justify-center px-4 py-2.5 bg-zinc-900 hover:bg-zinc-800 text-white rounded-lg text-sm font-medium transition-colors shrink-0">
                    Book an appointment
                </a>
            </div>

            <!-- Upcoming Appointments Section -->
            @php
                $customer = auth()->user()->customer ?? null;
                
                $upcomingAppointments = collect();
                $upcomingCount = 0;
                
                if ($customer) {
                    $upcomingAppointments = $customer->appointments()
                        ->with(['service', 'staff.user'])
                        ->whereIn('status', ['scheduled', 'confirmed'])
                        ->where('start_datetime', '>=', now())
                        ->orderBy('start_datetime', 'asc')
                        ->take(3)
                        ->get();
                    
                    $upcomingCount = $customer->appointments()
                        ->whereIn('status', ['scheduled', 'confirmed'])
                        ->where('start_datetime', '>=', now())
                        ->count();
                }
            @endphp

            <div class="bg-white rounded-xl border border-zinc-200 overflow-hidden mb-6">
                <div class="px-5 py-4 border-b border-zinc-100 flex justify-between items-center">
                    <div>
                        <h2 class="text-base font-semibold text-zinc-900">Upcoming Appointments</h2>
                        <p class="text-xs text-zinc-500 mt-0.5">Your next scheduled visits</p>
                    </div>
                    @if ($upcomingCount > 3)
                        <a href="{{ route('customer.appointments.index') }}" 
                           class="text-xs text-zinc-700 hover:text-zinc-900 font-medium">
                            View all &rarr;
                        </a>
                    @endif
                </div>

                <div class="p-6">
                    @if ($upcomingAppointments->count() > 0)
                        <div class="space-y-4">
                            @foreach ($upcomingAppointments as $appointment)
                                @include('customer.appointments.partials.appointment-card', [
                                    'appointment' => $appointment,
                                ])
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-12">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-calendar-times text-3xl text-gray-400"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-700 mb-2">No Upcoming Appointments</h3>
                            <p class="text-gray-500 mb-6">You don't have any appointments scheduled yet.</p>
                            <a href="{{ route('customer.staff') }}" 
                               class="inline-flex items-center px-4 py-2.5 bg-zinc-900 hover:bg-zinc-800 text-white rounded-lg text-sm font-medium transition-colors">
                                Book an appointment
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Quick Actions Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <a href="{{ route('customer.staff') }}" 
                   class="bg-white p-5 rounded-xl border border-zinc-200 hover:border-zinc-300 transition-colors">
                    <div class="w-9 h-9 bg-zinc-100 text-zinc-800 rounded-lg flex items-center justify-center mb-3">
                        <i class="fas fa-plus text-sm"></i>
                    </div>
                    <h3 class="text-sm font-semibold text-zinc-900 mb-0.5">Book appointment</h3>
                    <p class="text-xs text-zinc-500">Pick a stylist and time slot</p>
                </a>

                <a href="{{ route('customer.appointments.index') }}" 
                   class="bg-white p-5 rounded-xl border border-zinc-200 hover:border-zinc-300 transition-colors">
                    <div class="w-9 h-9 bg-zinc-100 text-zinc-800 rounded-lg flex items-center justify-center mb-3">
                        <i class="fas fa-calendar text-sm"></i>
                    </div>
                    <h3 class="text-sm font-semibold text-zinc-900 mb-0.5">My appointments</h3>
                    <p class="text-xs text-zinc-500">View upcoming and past visits</p>
                </a>

                <a href="{{ route('customer.profile.edit') }}" 
                   class="bg-white p-5 rounded-xl border border-zinc-200 hover:border-zinc-300 transition-colors">
                    <div class="w-9 h-9 bg-zinc-100 text-zinc-800 rounded-lg flex items-center justify-center mb-3">
                        <i class="fas fa-user text-sm"></i>
                    </div>
                    <h3 class="text-sm font-semibold text-zinc-900 mb-0.5">Profile settings</h3>
                    <p class="text-xs text-zinc-500">Update contact details and password</p>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
