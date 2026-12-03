<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Commission;
use App\Models\InventoryItem;
use App\Models\InventoryUpdate;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Models\StaffSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CoreWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    private function seedCore(): array
    {
        SalonSetting::updateOrCreate(['setting_id' => 1], [
            'opening_time' => '09:00:00',
            'closing_time' => '20:00:00',
            'slot_interval_minutes' => 60,
            'max_days_book_ahead' => 60,
            'cancel_cutoff_hours' => 2,
            'default_commission_rate' => 30,
            'commission_payment_day' => 15,
        ]);

        $admin = User::create([
            'full_name' => 'Admin User',
            'username' => 'admin1',
            'email' => 'admin@bellezarosa.local',
            'phone' => '09170000001',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $staffUser1 = User::create([
            'full_name' => 'Staff One',
            'username' => 'staff1',
            'email' => 'staff1@bellezarosa.local',
            'phone' => '09170000002',
            'password' => 'password',
            'role' => 'staff',
            'is_active' => true,
        ]);
        $staff1 = $staffUser1->staff()->create(['specialty' => 'all', 'color_code' => '#111111']);

        $staffUser2 = User::create([
            'full_name' => 'Staff Two',
            'username' => 'staff2',
            'email' => 'staff2@bellezarosa.local',
            'phone' => '09170000003',
            'password' => 'password',
            'role' => 'staff',
            'is_active' => true,
        ]);
        $staff2 = $staffUser2->staff()->create(['specialty' => 'hair', 'color_code' => '#222222']);

        $custUser1 = User::create([
            'full_name' => 'Customer One',
            'username' => 'cust1',
            'email' => 'cust1@bellezarosa.local',
            'phone' => '09170000004',
            'password' => 'password',
            'role' => 'customer',
            'is_active' => true,
        ]);
        $custUser2 = User::create([
            'full_name' => 'Customer Two',
            'username' => 'cust2',
            'email' => 'cust2@bellezarosa.local',
            'phone' => '09170000005',
            'password' => 'password',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $cat = ServiceCategory::create([
            'name' => 'Hair Services',
            'specialty' => 'hair',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $service = Service::create([
            'category_id' => $cat->id,
            'name' => 'Haircut',
            'duration_minutes' => 60,
            'price_regular' => 500,
            'price_premium' => 800,
            'is_premium' => true,
            'is_active' => true,
        ]);

        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day) {
            StaffSchedule::create([
                'staff_id' => $staff1->id,
                'day_of_week' => $day,
                'start_time' => '09:00',
                'end_time' => '18:00',
                'is_active' => true,
            ]);
        }

        return compact('admin', 'staffUser1', 'staff1', 'staffUser2', 'staff2', 'custUser1', 'custUser2', 'cat', 'service');
    }

    public function test_rbac_and_idor_protections(): void
    {
        $d = $this->seedCore();

        // Legacy unauthenticated endpoints must not exist
        $this->get('/reports/financial')->assertNotFound();
        $this->get('/appointments/create')->assertNotFound();

        // Customer cannot hit admin dashboard filter
        $this->actingAs($d['custUser1'])
            ->post('/dashboard/filter', ['date_range' => 'today'])
            ->assertForbidden();

        // Customer 1 books an appointment (trying to spoof customer_id = cust2 gets overridden to cust1)
        $slot = Carbon::tomorrow()->setTime(10, 0);
        $this->actingAs($d['custUser1'])
            ->post(route('customer.appointments.store'), [
                'customer_id' => $d['custUser2']->customer->id,
                'service_id' => $d['service']->id,
                'service_level' => 'regular',
                'staff_id' => $d['staff1']->id,
                'start_datetime' => $slot->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('customer.appointments.index'));

        $appt = Appointment::firstOrFail();
        $this->assertEquals($d['custUser1']->customer->id, $appt->customer_id);

        // Customer 2 cannot cancel Customer 1's appointment
        $this->actingAs($d['custUser2'])
            ->post(route('customer.appointments.cancel', $appt), ['cancellation_reason' => 'Not mine'])
            ->assertForbidden();

        // Staff 2 cannot view/update Staff 1's appointment
        $this->actingAs($d['staffUser2'])
            ->get(route('staff.appointments.show', $appt))
            ->assertForbidden();
        $this->actingAs($d['staffUser2'])
            ->post(route('staff.appointments.status', $appt), ['status' => 'confirmed'])
            ->assertForbidden();

        // Strict Admin vs Staff separation: staff blocked from all admin /dashboard/* pages
        $this->actingAs($d['staffUser1'])->get(route('dashboard.index'))->assertForbidden();
        $this->actingAs($d['staffUser1'])->post(route('dashboard.filter'), ['date_range' => 'today'])->assertForbidden();
        $this->actingAs($d['staffUser1'])->get(route('dashboard.appointments.index'))->assertForbidden();
        $this->actingAs($d['staffUser1'])->get(route('dashboard.services.index'))->assertForbidden();
        $this->actingAs($d['staffUser1'])->get(route('dashboard.payments.index'))->assertForbidden();
        $this->actingAs($d['staffUser1'])->get(route('dashboard.reports.revenue'))->assertForbidden();
        $this->actingAs($d['staffUser1'])->post(route('dashboard.inventory.items.store'), [
            'name' => 'Test', 'current_stock' => 1, 'minimum_stock' => 1, 'unit' => 'pcs',
        ])->assertForbidden();

        // Staff allowed on their own /staff/* portal + operational inventory view
        $this->actingAs($d['staffUser1'])->get(route('staff.dashboard'))->assertOk();
        $this->actingAs($d['staffUser1'])->get(route('staff.appointments'))->assertOk();
        $this->actingAs($d['staffUser1'])->get(route('dashboard.inventory.index'))->assertOk();

        // Admin blocked from staff-only portal
        $this->actingAs($d['admin'])->get(route('staff.dashboard'))->assertForbidden();
    }

    public function test_sqlite_full_lifecycle_payment_commission_refund_and_rebooking(): void
    {
        Mail::fake();
        $d = $this->seedCore();

        // 1. Cancel a future slot and re-book the exact same slot (proves unconditional UNIQUE was removed)
        $slot = Carbon::tomorrow()->setTime(11, 0);
        $this->actingAs($d['custUser1'])
            ->post(route('customer.appointments.store'), [
                'service_id' => $d['service']->id,
                'service_level' => 'regular',
                'staff_id' => $d['staff1']->id,
                'start_datetime' => $slot->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $cancelled = Appointment::firstOrFail();
        $this->actingAs($d['custUser1'])
            ->post(route('customer.appointments.cancel', $cancelled), [
                'cancellation_reason' => 'Schedule conflict with work meeting',
            ])
            ->assertRedirect();

        $this->assertEquals('cancelled', $cancelled->fresh()->status);

        // Re-book same exact staff_id + start_datetime
        $this->actingAs($d['custUser2'])
            ->post(route('customer.appointments.store'), [
                'service_id' => $d['service']->id,
                'service_level' => 'premium',
                'staff_id' => $d['staff1']->id,
                'start_datetime' => $slot->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $this->assertEquals(2, Appointment::count());

        // 2. Completed appointment -> online paid payment -> commission created -> refund cancels commission
        $pastAppt = Appointment::create([
            'customer_id' => $d['custUser1']->customer->id,
            'staff_id' => $d['staff1']->id,
            'service_id' => $d['service']->id,
            'service_level' => 'regular',
            'start_datetime' => now()->subHours(2),
            'end_datetime' => now()->subHour(),
            'total_amount' => 500,
            'status' => 'in_progress',
        ]);

        // Transition in_progress -> completed triggers AppointmentObserver (increments customer visits)
        $this->actingAs($d['admin'])
            ->post(route('dashboard.appointments.status', $pastAppt), ['status' => 'completed'])
            ->assertRedirect();

        $this->assertEquals('completed', $pastAppt->fresh()->status);
        $this->assertEquals(1, $d['custUser1']->customer->fresh()->total_visits);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $d['custUser1']->id,
            'type' => 'appointment_status_update',
        ]);

        // Record online payment as paid
        $this->actingAs($d['admin'])
            ->post(route('dashboard.payments.store'), [
                'appointment_id' => $pastAppt->id,
                'method' => 'online',
                'amount' => 500,
                'status' => 'paid',
            ])
            ->assertRedirect();

        $payment = Payment::where('appointment_id', $pastAppt->id)->firstOrFail();
        $this->assertEquals('online', $payment->method);
        $this->assertEquals('paid', $payment->status);

        // Staff 2 cannot view Staff 1's payment
        $this->actingAs($d['staffUser2'])
            ->get(route('dashboard.payments.show', $payment))
            ->assertForbidden();

        // Commission created (30% of 500 = 150)
        $commission = Commission::where('appointment_id', $pastAppt->id)->firstOrFail();
        $this->assertEquals(150.0, (float) $commission->amount);
        $this->assertEquals('pending', $commission->status);

        // Revenue report must NOT double-count (500, not 1000)
        $revResp = $this->actingAs($d['admin'])
            ->getJson(route('dashboard.reports.revenue', [
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
            ]))
            ->assertOk();
        $this->assertEquals(500.0, (float) $revResp->json('data.total_revenue'));

        // Refunding payment notifies customer's user (no Customer::notify crash) and cancels pending commission
        $this->actingAs($d['admin'])
            ->post(route('dashboard.payments.status', $payment), [
                'status' => 'refunded',
                'cancellation_reason' => 'Customer requested refund',
            ])
            ->assertRedirect();

        $this->assertEquals('refunded', $payment->fresh()->status);
        $this->assertEquals('cancelled', $commission->fresh()->status);
    }

    public function test_messaging_routes_unread_counts_and_staff_schedules(): void
    {
        $d = $this->seedCore();

        // Static /messages/unread-count must not be shadowed by /messages/{user}
        $this->actingAs($d['custUser1'])
            ->getJson(route('messages.unreadCount'))
            ->assertOk()
            ->assertJson(['unread_messages' => 0]);

        // Send message from cust1 -> staff1
        $this->actingAs($d['custUser1'])
            ->postJson(route('messages.send', $d['staffUser1']), ['message' => 'Hello Anna!'])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Sender should have 0 unread; receiver should have 1 unread (proves scopeBetweenUsers precedence fix)
        $this->assertEquals(0, $d['custUser1']->unread_messages_count);
        $this->assertEquals(1, $d['staffUser1']->unread_messages_count);

        // Conversation view renders cleanly
        $this->actingAs($d['staffUser1'])
            ->get(route('messages.conversation', $d['custUser1']))
            ->assertOk();
        $this->assertEquals(0, $d['staffUser1']->fresh()->unread_messages_count);

        // Adjacent shifts allowed, overlapping shifts rejected on SQLite
        $this->actingAs($d['staffUser2'])
            ->postJson(route('staff.schedule.store'), [
                'day_of_week' => 'monday',
                'start_time' => '09:00',
                'end_time' => '12:00',
            ])
            ->assertOk();

        $this->actingAs($d['staffUser2'])
            ->postJson(route('staff.schedule.store'), [
                'day_of_week' => 'monday',
                'start_time' => '12:00',
                'end_time' => '17:00',
            ])
            ->assertOk();

        $this->actingAs($d['staffUser2'])
            ->postJson(route('staff.schedule.store'), [
                'day_of_week' => 'monday',
                'start_time' => '11:00',
                'end_time' => '13:00',
            ])
            ->assertStatus(422);

        // Inventory low-stock report works accurately (no DB::raw on Collection)
        InventoryItem::create(['name' => 'Shampoo', 'current_stock' => 2, 'minimum_stock' => 5, 'unit' => 'btl']);
        InventoryItem::create(['name' => 'Conditioner', 'current_stock' => 20, 'minimum_stock' => 5, 'unit' => 'btl']);
        $invResp = $this->actingAs($d['admin'])
            ->getJson(route('dashboard.reports.inventory', [
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
            ]))
            ->assertOk();
        $this->assertEquals(1, $invResp->json('data.low_stock_count'));
    }

    public function test_all_role_pages_render_without_errors(): void
    {
        $d = $this->seedCore();

        // Guest pages
        foreach (['/', '/login', '/register', '/privacy', '/terms', '/forgot-password'] as $path) {
            $this->get($path)->assertOk();
        }

        // Admin pages
        foreach ([
            '/dashboard',
            '/dashboard/appointments',
            '/dashboard/appointments/create',
            '/dashboard/services',
            '/dashboard/payments',
            '/dashboard/reports',
            '/dashboard/reports/appointments',
            '/dashboard/reports/revenue',
            '/dashboard/reports/inventory',
            '/dashboard/commissions',
            '/dashboard/commissions/settings',
            '/dashboard/commissions/report',
            '/dashboard/settings',
            '/dashboard/inventory',
            '/dashboard/inventory/daily-update',
            '/dashboard/users',
            '/messages',
            '/messages/unread-count',
            '/messages/notifications',
            '/notifications',
            '/notifications/unread-count',
            '/notifications/latest',
            '/profile',
        ] as $path) {
            $this->actingAs($d['admin'])->get($path)->assertOk();
        }
        $this->actingAs($d['admin'])->get('/dashboard/reports/financial')->assertRedirect();

        // Staff pages
        foreach ([
            '/staff/dashboard',
            '/staff/appointments',
            '/staff/commission',
            '/staff/schedule',
            '/staff/statistics',
            '/staff/profile',
        ] as $path) {
            $this->actingAs($d['staffUser1'])->get($path)->assertOk();
        }

        // Customer pages
        foreach ([
            '/customer/dashboard',
            '/customer/staff',
            '/customer/appointments',
            '/customer/appointments/create',
            '/customer/profile',
        ] as $path) {
            $this->actingAs($d['custUser1'])->get($path)->assertOk();
        }
    }
}
