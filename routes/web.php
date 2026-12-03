<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerBookingController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\StaffScheduleController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// Guest Routes
Route::get('/', function () {
    return view('landing');
})->name('landing');

// Static Pages
Route::get('/privacy', function () {
    return view('privacy');
})->name('privacy');

Route::get('/terms', function () {
    return view('terms');
})->name('terms');

// Custom Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Notification Routes
Route::middleware(['auth'])->group(function () {
    // Notification routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('mark-as-read');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark-all-read');
        Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::get('/latest', [NotificationController::class, 'latest'])->name('latest');
    });
});

// Authenticated Routes
Route::middleware(['auth'])->group(function () {

    Route::middleware(['role:customer'])->prefix('customer')->name('customer.')->group(function () {

        // Customer Dashboard    
        Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
        // Staff Listing
        Route::get('/staff', [CustomerDashboardController::class, 'staff'])->name('staff');
        Route::get('/staff/{id}', [CustomerDashboardController::class, 'showStaff'])->name('staff.show');
        // Appointments
        Route::prefix('appointments')->name('appointments.')->group(function () {
            Route::get('/', [AppointmentController::class, 'customerIndex'])->name('index');
            Route::get('/create', [AppointmentController::class, 'create'])->name('create');
            Route::post('/', [AppointmentController::class, 'store'])->name('store');
            Route::get('/{appointment}', [AppointmentController::class, 'show'])->name('show');
            Route::get('/{appointment}/cancel', [AppointmentController::class, 'showCustomerCancelForm'])->name('cancel.form');
            Route::post('/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('cancel');
            Route::post('/check-availability', [AppointmentController::class, 'checkAvailability'])->name('checkAvailability');
        });

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Home redirect based on role
    Route::get('/home', function () {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if ($user && $user->isAdmin()) {
            return redirect()->route('dashboard.index');
        }
        if ($user && $user->isStaff()) {
            return redirect()->route('staff.dashboard');
        }
        if ($user && $user->isCustomer()) {
            return redirect()->route('customer.dashboard');
        }
        return view('landing');
    })->name('home');

    // Messaging routes (accessible by all authenticated users; static paths before /{user})
    Route::prefix('messages')->name('messages.')->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::get('/unread-count', [MessageController::class, 'getUnreadCount'])->name('unreadCount');
        Route::post('/mark-all-read', [MessageController::class, 'markAllAsRead'])->name('markAllRead');
        Route::get('/notifications', [MessageController::class, 'getNotifications'])->name('notifications');
        Route::get('/refresh/{user}', [MessageController::class, 'refreshConversation'])->name('refresh');
        Route::get('/{user}', [MessageController::class, 'getConversation'])->name('conversation');
        Route::post('/{user}/send', [MessageController::class, 'sendMessage'])->name('send');
    });

    // Staff-specific routes
    Route::middleware(['role:staff'])->prefix('staff')->name('staff.')->group(function () {
        Route::get('/dashboard', [StaffController::class, 'dashboard'])->name('dashboard');
        Route::get('/appointments', [StaffController::class, 'appointments'])->name('appointments');
        Route::get('/appointments/{appointment}', [StaffController::class, 'showAppointment'])->name('appointments.show');
        Route::post('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status');
        Route::get('/commission', [StaffController::class, 'commissionReport'])->name('commission');
        Route::get('/statistics', [StaffController::class, 'getStatistics'])->name('statistics');
        
        // Weekly Schedule routes
        Route::get('/schedule', [StaffScheduleController::class, 'index'])->name('schedule');
        Route::post('/schedule', [StaffScheduleController::class, 'store'])->name('schedule.store');
        Route::get('/schedule/{schedule}', [StaffScheduleController::class, 'show'])->name('schedule.show');
        Route::put('/schedule/{schedule}', [StaffScheduleController::class, 'update'])->name('schedule.update');
        Route::delete('/schedule/{schedule}', [StaffScheduleController::class, 'destroy'])->name('schedule.destroy');
        
        // Staff Profile routes
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

    // Admin-only routes
    Route::middleware(['role:admin'])->prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('index');
        Route::post('/filter', [DashboardController::class, 'filter'])->name('filter');

        // User & Staff Management
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role.update');
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role');
        Route::patch('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        // Appointments (specific routes BEFORE resource routes)
        Route::post('appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status');
        Route::get('appointments/{appointment}/cancel', [AppointmentController::class, 'showCancelForm'])->name('appointments.cancel.form');
        Route::post('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
        Route::post('appointments/check-availability', [AppointmentController::class, 'checkAvailability'])->name('appointments.checkAvailability');
        Route::resource('appointments', AppointmentController::class)->except(['destroy']);

        // Services (create/edit/delete handled via modals on index)
        Route::resource('services', ServiceController::class)->only(['index', 'store', 'update', 'destroy']);

        // Payments
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('appointments/{appointment}/payment/create', [PaymentController::class, 'createForAppointment'])->name('payments.create');
        Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::post('payments/{payment}/status', [PaymentController::class, 'updateStatus'])->name('payments.status');
        Route::get('payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
        Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');

        // Reports
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportsController::class, 'index'])->name('index');
            Route::get('/appointments', [ReportsController::class, 'appointments'])->name('appointments');
            Route::get('/revenue', [ReportsController::class, 'revenue'])->name('revenue');
            Route::get('/inventory', [ReportsController::class, 'inventory'])->name('inventory');
            Route::post('/download', [ReportsController::class, 'download'])->name('download');
            Route::get('/financial', [ReportsController::class, 'financial'])->name('financial');
        });

        // Commissions
        Route::prefix('commissions')->name('commissions.')->group(function () {
            Route::get('/', [CommissionController::class, 'index'])->name('index');
            Route::get('/settings', [CommissionController::class, 'showSettings'])->name('settings');
            Route::post('/settings', [CommissionController::class, 'updateSettings'])->name('settings.update');
            Route::get('/report', [CommissionController::class, 'showReportForm'])->name('report');
            Route::post('/report/generate', [CommissionController::class, 'generateReport'])->name('report.generate');
            Route::post('/bulk-pay', [CommissionController::class, 'payCommissions'])->name('bulk-pay');
            Route::get('/{commission}', [CommissionController::class, 'show'])->name('show');
            Route::post('/{commission}/pay', [CommissionController::class, 'paySingle'])->name('pay');
        });

        // Salon Settings
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/', [SettingsController::class, 'index'])->name('index');
            Route::post('/', [SettingsController::class, 'update'])->name('update');
        });

        // Inventory item creation (Admin only)
        Route::post('/inventory/items', [InventoryController::class, 'storeItem'])->name('inventory.items.store');
    });

    // Shared operational inventory stock updates (layout-isolated per role)
    Route::middleware(['role:admin,staff'])->prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/daily-update', [InventoryController::class, 'dailyUpdate'])->name('inventory.daily-update');
        Route::post('/inventory/daily-update-save', [InventoryController::class, 'saveDailyUpdates'])->name('inventory.daily-update.save');
        Route::get('/inventory/items/{item}', [InventoryController::class, 'getItem'])->name('inventory.items.show');
        Route::post('/inventory/items/{item}/update-stock', [InventoryController::class, 'updateStock'])->name('inventory.items.update-stock');
    });
});