<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AppointmentAddon;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\InventoryUpdate;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\ReportHistory;
use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\Staff;
use App\Models\StaffSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    private const MARKER = '[seed:demo]';
    private const COMMISSION_RATE = 30.00;

    public function run(): void
    {
        $this->seedSalonSettings();
        $this->seedSchedules();
        $this->seedCustomerProfiles();
        $this->seedAppointments();
        $this->refreshCustomerStats();
        $this->seedMessages();
        $this->seedNotifications();
        $this->seedInventoryHistory();
        $this->seedReportHistory();

        $this->command?->info('DemoDataSeeder: seeded schedules, appointments, payments, commissions, messages, notifications, inventory history, and reports.');
    }

    private function seedSalonSettings(): void
    {
        SalonSetting::updateOrCreate(
            ['setting_id' => 1],
            [
                'opening_time' => '09:00:00',
                'closing_time' => '20:00:00',
                'slot_interval_minutes' => 60,
                'max_days_book_ahead' => 60,
                'cancel_cutoff_hours' => 2,
                'default_commission_rate' => self::COMMISSION_RATE,
                'commission_payment_day' => 15,
            ]
        );
    }

    private function seedSchedules(): void
    {
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        $patterns = [
            'annacruz' => [
                'days' => array_slice($days, 0, 6),
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'max_appointments' => 8,
            ],
            'mariasantos' => [
                'days' => array_slice($days, 0, 6),
                'start_time' => '10:00:00',
                'end_time' => '19:00:00',
                'max_appointments' => 6,
            ],
            'lizareyes' => [
                'days' => $days,
                'start_time' => '09:00:00',
                'end_time' => '20:00:00',
                'max_appointments' => null,
            ],
        ];

        foreach ($patterns as $username => $pattern) {
            $staff = Staff::whereHas('user', fn ($query) => $query->where('username', $username))->first();

            if (! $staff) {
                continue;
            }

            foreach ($pattern['days'] as $day) {
                StaffSchedule::updateOrCreate(
                    [
                        'staff_id' => $staff->id,
                        'day_of_week' => $day,
                        'start_time' => $pattern['start_time'],
                        'end_time' => $pattern['end_time'],
                    ],
                    [
                        'max_appointments' => $pattern['max_appointments'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    private function seedCustomerProfiles(): void
    {
        $profiles = [
            'johnsmith' => [
                'gender' => 'male',
                'birth_date' => '1992-04-18',
                'notes' => 'Prefers a quiet appointment and a classic cut.',
            ],
            'maryjohnson' => [
                'gender' => 'female',
                'birth_date' => '1995-09-02',
                'notes' => 'Loyal nail client; prefers gel polish.',
            ],
            'davidwilliams' => [
                'gender' => 'male',
                'birth_date' => '1988-12-11',
                'notes' => 'Usually books foot spa and pedicure together.',
            ],
        ];

        foreach ($profiles as $username => $profile) {
            $user = User::where('username', $username)->first();

            if (! $user || ! $user->isCustomer()) {
                continue;
            }

            $customer = Customer::firstOrNew(['user_id' => $user->id]);
            $customer->fill([
                'full_name' => $user->full_name,
                'username' => $user->username,
                'phone' => $user->phone,
                'email' => $user->email,
                'gender' => in_array($customer->gender, ['male', 'female'], true) ? $customer->gender : $profile['gender'],
                'birth_date' => $customer->birth_date ?? $profile['birth_date'],
                'notes' => $customer->notes ?? $profile['notes'],
            ]);
            $customer->save();
        }
    }

    private function seedAppointments(): void
    {
        $staffMembers = Staff::with(['user', 'schedules'])
            ->whereHas('user', fn ($query) => $query->whereIn('username', ['annacruz', 'mariasantos', 'lizareyes']))
            ->get()
            ->sortBy(fn (Staff $staff) => $staff->user->username)
            ->values();

        $customers = Customer::whereIn('username', ['johnsmith', 'maryjohnson', 'davidwilliams'])
            ->orderBy('id')
            ->get();

        if ($staffMembers->isEmpty() || $customers->isEmpty() || ! Service::where('is_active', true)->exists()) {
            $this->command?->warn('DemoDataSeeder: missing staff, customers, or services; skipping appointments.');
            return;
        }

        $this->deletePreviousDemoAppointments();

        $pastPlans = [
            [45, ['completed', 'completed', 'completed']],
            [30, ['completed', 'completed', 'completed']],
            [14, ['completed', 'completed', 'completed']],
            [7, ['completed', 'no_show', 'cancelled']],
            [2, ['completed', 'completed', 'failed']],
        ];

        $futurePlans = [
            [2, ['confirmed', 'scheduled', 'confirmed']],
            [5, ['scheduled', 'confirmed', 'scheduled']],
        ];

        $index = 0;

        foreach ($pastPlans as [$daysAgo, $statuses]) {
            $date = now()->startOfDay()->subDays($daysAgo);
            $index = $this->createAppointmentsForDate($date, $staffMembers, $customers, $statuses, $index);
        }

        $today = now()->startOfDay();
        foreach ($staffMembers as $staffIndex => $staff) {
            $schedule = $this->scheduleFor($staff, $today);

            if (! $schedule) {
                continue;
            }

            $start = now()->copy()->addMinutes(30 + ($staffIndex * 45))->startOfMinute();
            $windowStart = Carbon::parse($today->toDateString() . ' ' . $schedule->start_time);
            $windowEnd = Carbon::parse($today->toDateString() . ' ' . $schedule->end_time);

            if ($start->lt($windowStart)) {
                $start = $windowStart->copy()->addHour();
            }

            if ($start->gt($windowEnd->copy()->subHour())) {
                $start = $windowStart->copy()->addHours(2 + $staffIndex);
            }

            $status = $start->isFuture() ? 'confirmed' : 'in_progress';
            $this->createAppointment($staff, $customers[$index % $customers->count()], $start, $status, $index);
            $index++;
        }

        foreach ($futurePlans as [$daysAhead, $statuses]) {
            $date = now()->startOfDay()->addDays($daysAhead);
            $index = $this->createAppointmentsForDate($date, $staffMembers, $customers, $statuses, $index);
        }
    }

    private function createAppointmentsForDate(Carbon $date, $staffMembers, $customers, array $statuses, int $index): int
    {
        foreach ($staffMembers as $staffIndex => $staff) {
            $schedule = $this->scheduleFor($staff, $date);

            if (! $schedule) {
                continue;
            }

            $start = Carbon::parse($date->toDateString() . ' ' . $schedule->start_time)
                ->addMinutes(60 + ($staffIndex * 60));
            $status = $statuses[$staffIndex % count($statuses)];

            $this->createAppointment($staff, $customers[$index % $customers->count()], $start, $status, $index);
            $index++;
        }

        return $index;
    }

    private function createAppointment(Staff $staff, Customer $customer, Carbon $start, string $status, int $index): void
    {
        $service = $this->serviceFor($staff, $index);

        if (! $service) {
            return;
        }

        $level = $service->price_premium && $index % 3 === 0 ? 'premium' : 'regular';
        $basePrice = $level === 'premium'
            ? ($service->price_premium ?? $service->price_regular ?? 0)
            : ($service->price_regular ?? 0);

        $addon = $this->addonFor($service, $index);
        $addonPrice = 0.0;
        $addonDuration = 0;

        if ($addon) {
            $addonPrice = (float) ($level === 'premium'
                ? ($addon->price_premium ?? $addon->price_regular ?? 0)
                : ($addon->price_regular ?? 0));
            $addonDuration = (int) $addon->duration_minutes;
        }

        $duration = (int) $service->duration_minutes + $addonDuration;
        $end = $start->copy()->addMinutes($duration);
        $total = (float) $basePrice + $addonPrice;

        $methods = ['cash', 'gcash', 'bank_transfer', 'online'];
        $paymentMethod = $status === 'completed' ? $methods[$index % count($methods)] : 'unpaid';

        $cancellationReason = match ($status) {
            'cancelled' => 'Customer had a schedule conflict.',
            'failed' => 'Payment could not be completed.',
            'no_show' => 'Customer did not arrive for the appointment.',
            default => null,
        };
        $cancelledAt = match ($status) {
            'no_show' => $start->copy()->addMinutes(30),
            'cancelled', 'failed' => $start->copy()->subDay(),
            default => null,
        };

        $appointment = Appointment::create([
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'service_level' => $level,
            'start_datetime' => $start,
            'end_datetime' => $end,
            'status' => $status,
            'payment_method' => $paymentMethod,
            'total_amount' => $total,
            'notes' => self::MARKER . ($status === 'completed' && $index % 9 === 0 ? ' Walk-in service.' : ' Demo appointment.'),
            'is_walk_in' => $status === 'completed' && $index % 9 === 0,
            'cancellation_reason' => $cancellationReason,
            'cancelled_by' => in_array($status, ['cancelled', 'failed'], true) ? ($customer->user_id ?? $staff->user_id) : null,
            'cancelled_at' => $cancelledAt,
        ]);

        if ($addon) {
            AppointmentAddon::create([
                'appointment_id' => $appointment->id,
                'service_id' => $addon->id,
                'name' => $addon->name,
                'price' => $addonPrice,
            ]);
        }

        if ($status === 'completed') {
            $isCash = $paymentMethod === 'cash';
            $customerPayment = $isCash ? $total + 100 : $total;

            Payment::create([
                'appointment_id' => $appointment->id,
                'customer_id' => $customer->id,
                'amount' => $total,
                'customer_payment' => $customerPayment,
                'change_amount' => $isCash ? 100 : 0,
                'method' => $paymentMethod,
                'status' => 'paid',
                'reference_number' => in_array($paymentMethod, ['gcash', 'bank_transfer', 'online'], true)
                    ? strtoupper(substr($paymentMethod, 0, 2)) . '-' . str_pad((string) $appointment->id, 6, '0', STR_PAD_LEFT)
                    : null,
                'payment_details' => [],
                'paid_at' => $end->copy()->addMinutes(10),
                'notes' => self::MARKER . ' Paid at checkout.',
            ]);

            Commission::updateOrCreate(
                ['appointment_id' => $appointment->id, 'staff_id' => $staff->id],
                [
                    'service_amount' => $total,
                    'commission_rate' => self::COMMISSION_RATE,
                    'amount' => round($total * self::COMMISSION_RATE / 100, 2),
                    'status' => $start->lt(now()->subDays(21)) ? 'paid' : 'pending',
                    'payment_date' => $start->lt(now()->subDays(21)) ? $end->copy()->addDays(3)->toDateString() : null,
                    'notes' => self::MARKER . ' Commission for completed appointment.',
                ]
            );
        } elseif ($status === 'failed') {
            Payment::create([
                'appointment_id' => $appointment->id,
                'customer_id' => $customer->id,
                'amount' => $total,
                'customer_payment' => $total,
                'change_amount' => 0,
                'method' => 'gcash',
                'status' => 'failed',
                'reference_number' => 'GC-FAIL-' . str_pad((string) $appointment->id, 4, '0', STR_PAD_LEFT),
                'payment_details' => [],
                'paid_at' => null,
                'notes' => self::MARKER . ' Payment failed before confirmation.',
            ]);
        }
    }

    private function scheduleFor(Staff $staff, Carbon $date): ?StaffSchedule
    {
        $day = strtolower($date->format('l'));

        return $staff->schedules->first(
            fn (StaffSchedule $schedule) => $schedule->is_active && $schedule->day_of_week === $day
        );
    }

    private function serviceFor(Staff $staff, int $index): ?Service
    {
        $services = Service::where('is_active', true)
            ->when($staff->specialty !== 'all', function ($query) use ($staff) {
                $query->whereHas('category', fn ($category) => $category->whereIn('specialty', [$staff->specialty, 'all', 'both']));
            })
            ->orderBy('id')
            ->get();

        if ($services->isEmpty()) {
            $services = Service::where('is_active', true)->orderBy('id')->get();
        }

        return $services->isEmpty() ? null : $services[$index % $services->count()];
    }

    private function addonFor(Service $service, int $index): ?Service
    {
        if ($index % 3 !== 0) {
            return null;
        }

        $addons = Service::where('is_active', true)
            ->where('id', '!=', $service->id)
            ->where('category_id', $service->category_id)
            ->where('duration_minutes', '<=', 60)
            ->orderBy('id')
            ->get();

        if ($addons->isEmpty()) {
            $addons = Service::where('is_active', true)
                ->where('id', '!=', $service->id)
                ->where('duration_minutes', '<=', 60)
                ->orderBy('id')
                ->get();
        }

        return $addons->isEmpty() ? null : $addons[$index % $addons->count()];
    }

    private function deletePreviousDemoAppointments(): void
    {
        $appointmentIds = Appointment::where('notes', 'like', self::MARKER . '%')->pluck('id');

        if ($appointmentIds->isEmpty()) {
            return;
        }

        AppointmentAddon::whereIn('appointment_id', $appointmentIds)->delete();
        Payment::whereIn('appointment_id', $appointmentIds)->delete();
        Commission::whereIn('appointment_id', $appointmentIds)->delete();
        Message::whereIn('appointment_id', $appointmentIds)->update(['appointment_id' => null]);
        Appointment::whereIn('id', $appointmentIds)->delete();
    }

    private function refreshCustomerStats(): void
    {
        foreach (Customer::all() as $customer) {
            $completed = $customer->appointments()->where('status', 'completed');

            $customer->update([
                'total_visits' => (clone $completed)->count(),
                'total_spent' => (clone $completed)->sum('total_amount'),
                'last_visit' => (clone $completed)->max('start_datetime'),
            ]);
        }
    }

    private function seedMessages(): void
    {
        $users = User::whereIn('username', ['nina', 'annacruz', 'mariasantos', 'lizareyes', 'johnsmith', 'maryjohnson', 'davidwilliams'])
            ->get()
            ->keyBy('username');

        $threads = [
            ['johnsmith', 'annacruz', "Hi Anna! I have a hair appointment coming up. Can we do a trim instead of a full cut?", false],
            ['annacruz', 'johnsmith', "Hi John! Of course, I'll note that for your visit. See you soon!", true],
            ['maryjohnson', 'nina', "Hello! I'd like to move my nail appointment to the weekend if there's an opening.", false],
            ['nina', 'maryjohnson', "Hi Mary! We have Saturday slots available. I'll have the front desk confirm.", true],
            ['davidwilliams', 'mariasantos', "Thanks for the great pedicure yesterday! My feet feel amazing.", false],
            ['mariasantos', 'davidwilliams', "Thank you, David! Glad you enjoyed it. See you next time!", true],
            ['lizareyes', 'johnsmith', "Hi John! Just a reminder that your appointment is confirmed.", false],
            ['johnsmith', 'lizareyes', "Got it, thank you!", true],
        ];

        foreach ($threads as [$sender, $receiver, $message, $isRead]) {
            if (! isset($users[$sender], $users[$receiver])) {
                continue;
            }

            Message::firstOrCreate(
                [
                    'sender_id' => $users[$sender]->id,
                    'receiver_id' => $users[$receiver]->id,
                    'message' => $message,
                ],
                [
                    'is_read' => $isRead,
                    'read_at' => $isRead ? now() : null,
                ]
            );
        }
    }

    private function seedNotifications(): void
    {
        $users = User::whereIn('username', ['nina', 'annacruz', 'mariasantos', 'lizareyes', 'johnsmith', 'maryjohnson', 'davidwilliams'])
            ->get()
            ->keyBy('username');

        $sets = [
            'nina' => [
                ['inventory_alert', 'Reminder: review inventory stock levels before the weekend.', 'fa-exclamation-triangle', route('dashboard.inventory.index'), false],
                ['appointment_status_update', 'A new appointment was booked for John Smith.', 'fa-calendar-plus', route('dashboard.appointments.index'), false],
            ],
            'annacruz' => [
                ['appointment_status_update', 'You have a new appointment assigned this week.', 'fa-calendar-check', route('staff.appointments'), false],
                ['message', 'John Smith sent you a message.', 'fa-envelope', $users->has('johnsmith') ? route('messages.conversation', $users['johnsmith']->id) : route('messages.index'), false],
            ],
            'mariasantos' => [
                ['appointment_status_update', 'You have a new appointment assigned this week.', 'fa-calendar-check', route('staff.appointments'), false],
            ],
            'lizareyes' => [
                ['schedule_reminder', 'Your weekly schedule is up to date.', 'fa-clock', route('staff.schedule'), true],
            ],
            'johnsmith' => [
                ['appointment_status_update', 'Your appointment has been confirmed.', 'fa-calendar-check', route('customer.appointments.index'), false],
                ['message', 'Liza Reyes sent you a message.', 'fa-envelope', $users->has('lizareyes') ? route('messages.conversation', $users['lizareyes']->id) : route('messages.index'), false],
            ],
            'maryjohnson' => [
                ['appointment_status_update', 'Your appointment is scheduled for this week.', 'fa-calendar-check', route('customer.appointments.index'), true],
                ['message', 'Nina Angela Malinaw replied to your message.', 'fa-envelope', $users->has('nina') ? route('messages.conversation', $users['nina']->id) : route('messages.index'), false],
            ],
            'davidwilliams' => [
                ['payment_status_update', 'Your payment has been marked as paid. Thank you!', 'fa-credit-card', route('customer.appointments.index'), true],
            ],
        ];

        foreach ($sets as $username => $notifications) {
            $user = $users->get($username);

            if (! $user || $user->customNotifications()->exists()) {
                continue;
            }

            foreach ($notifications as [$type, $message, $icon, $url, $isRead]) {
                Notification::create([
                    'user_id' => $user->id,
                    'type' => $type,
                    'data' => [
                        'message' => $message,
                        'icon' => $icon,
                        'url' => $url,
                    ],
                    'is_read' => $isRead,
                    'read_at' => $isRead ? now() : null,
                ]);
            }
        }
    }

    private function seedInventoryHistory(): void
    {
        $admin = User::where('username', 'nina')->first();

        if (! $admin) {
            return;
        }

        $itemNames = [
            'Professional Shampoo',
            'Hair Color - Black',
            'Gel Polish - Assorted Colors',
            'Cotton Balls',
            'Disposable Gloves',
        ];

        foreach ($itemNames as $name) {
            $item = InventoryItem::where('name', $name)->first();

            if (! $item || $item->current_stock < 5) {
                continue;
            }

            $beforeDelivery = $item->current_stock - 5;

            InventoryUpdate::updateOrCreate(
                [
                    'item_id' => $item->id,
                    'type' => 'add',
                    'quantity' => 10,
                    'previous_stock' => $beforeDelivery,
                    'new_stock' => $beforeDelivery + 10,
                    'remark' => self::MARKER . ' Supplier delivery received.',
                ],
                [
                    'updated_by' => $admin->id,
                    'update_date' => now()->subDays(10)->toDateString(),
                ]
            );

            InventoryUpdate::updateOrCreate(
                [
                    'item_id' => $item->id,
                    'type' => 'subtract',
                    'quantity' => 5,
                    'previous_stock' => $beforeDelivery + 10,
                    'new_stock' => $beforeDelivery + 5,
                    'remark' => self::MARKER . ' Used during salon services.',
                ],
                [
                    'updated_by' => $admin->id,
                    'update_date' => now()->subDays(3)->toDateString(),
                ]
            );
        }
    }

    private function seedReportHistory(): void
    {
        $admin = User::where('username', 'nina')->first();

        if (! $admin) {
            return;
        }

        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $lastMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $reports = [
            [
                'report_type' => 'appointments',
                'start_date' => $monthStart->toDateString(),
                'end_date' => $now->toDateString(),
                'filename' => 'appointments_report_' . $monthStart->toDateString() . '_to_' . $now->toDateString() . '.txt',
                'record_count' => Appointment::whereBetween('start_datetime', [$monthStart, $now])->count(),
            ],
            [
                'report_type' => 'revenue',
                'start_date' => $lastMonthStart->toDateString(),
                'end_date' => $lastMonthEnd->toDateString(),
                'filename' => 'revenue_report_' . $lastMonthStart->toDateString() . '_to_' . $lastMonthEnd->toDateString() . '.txt',
                'record_count' => Payment::where('status', 'paid')->whereBetween('paid_at', [$lastMonthStart, $lastMonthEnd])->count(),
            ],
            [
                'report_type' => 'inventory',
                'start_date' => $now->copy()->subDays(30)->toDateString(),
                'end_date' => $now->toDateString(),
                'filename' => 'inventory_report_' . $now->copy()->subDays(30)->toDateString() . '_to_' . $now->toDateString() . '.txt',
                'record_count' => InventoryUpdate::whereBetween('update_date', [$now->copy()->subDays(30)->toDateString(), $now->toDateString()])->count(),
            ],
        ];

        foreach ($reports as $report) {
            ReportHistory::updateOrCreate(
                [
                    'user_id' => $admin->id,
                    'report_type' => $report['report_type'],
                    'filename' => $report['filename'],
                ],
                [
                    'start_date' => $report['start_date'],
                    'end_date' => $report['end_date'],
                    'record_count' => $report['record_count'],
                    'parameters' => [
                        'type' => $report['report_type'],
                        'start_date' => $report['start_date'],
                        'end_date' => $report['end_date'],
                        'generated_at' => $now->toDateTimeString(),
                    ],
                ]
            );
        }
    }
}
