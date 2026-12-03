@extends('layouts.dashboard')

@section('title', 'Edit Appointment')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Edit Appointment #{{ $appointment->id }}</h1>
            <p class="text-sm text-gray-600 mt-1">Update customer, staff, service, or scheduled time.</p>
        </div>
        <a href="{{ route('dashboard.appointments.show', $appointment) }}"
           class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium">
            Back to Details
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="POST" action="{{ route('dashboard.appointments.update', $appointment) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="customer_id" class="block text-sm font-medium text-gray-700 mb-1">Customer</label>
                <select id="customer_id" name="customer_id" required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id', $appointment->customer_id) == $customer->id)>
                            {{ $customer->full_name }} ({{ $customer->phone }})
                        </option>
                    @endforeach
                </select>
                @error('customer_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="service_id" class="block text-sm font-medium text-gray-700 mb-1">Service</label>
                    <select id="service_id" name="service_id" required
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($servicesByCategory as $categoryName => $catServices)
                            <optgroup label="{{ $categoryName ?: 'Other' }}">
                                @foreach ($catServices as $service)
                                    <option value="{{ $service->id }}" @selected(old('service_id', $appointment->service_id) == $service->id)>
                                        {{ $service->name }} ({{ $service->duration_minutes }}m - ₱{{ number_format($service->price_regular, 2) }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('service_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="service_level" class="block text-sm font-medium text-gray-700 mb-1">Service Tier</label>
                    <select id="service_level" name="service_level" required
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        <option value="regular" @selected(old('service_level', $appointment->service_level) === 'regular')>Regular</option>
                        <option value="premium" @selected(old('service_level', $appointment->service_level) === 'premium')>Premium</option>
                    </select>
                    @error('service_level') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="staff_id" class="block text-sm font-medium text-gray-700 mb-1">Staff</label>
                    <select id="staff_id" name="staff_id" required
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($staff as $member)
                            <option value="{{ $member->id }}" @selected(old('staff_id', $appointment->staff_id) == $member->id)>
                                {{ $member->user->full_name ?? 'Staff #' . $member->id }}
                            </option>
                        @endforeach
                    </select>
                    @error('staff_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="start_datetime" class="block text-sm font-medium text-gray-700 mb-1">Date &amp; Time</label>
                    <input type="datetime-local" id="start_datetime" name="start_datetime" required
                           value="{{ old('start_datetime', $appointment->start_datetime?->format('Y-m-d\TH:i')) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    @error('start_datetime') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                <textarea id="notes" name="notes" rows="3"
                          class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('notes', $appointment->notes) }}</textarea>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('dashboard.appointments.index') }}"
                   class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 text-sm font-medium">
                    Cancel
                </a>
                <button type="submit"
                        class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
