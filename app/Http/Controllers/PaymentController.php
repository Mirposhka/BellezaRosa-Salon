<?php
// [file name]: PaymentController.php
namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Notification;
use App\Notifications\PaymentStatusUpdated;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Commission;
use App\Models\SalonSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    private function authorizeAppointment(Appointment $appointment): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->isStaff() && (!$user->staff || $appointment->staff_id !== $user->staff->id)) {
            abort(403, 'You can only manage payments for your own appointments.');
        }
    }

    public function index()
    {
        // Load payments with relationships
        $query = Payment::with(['appointment.service', 'appointment.staff.user', 'customer']);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        // Staff can only view payments for their own appointments
        if ($user->isStaff() && $user->staff) {
            $query->whereHas('appointment', function ($q) use ($user) {
                $q->where('staff_id', $user->staff->id);
            });
        }

        $statsBase = clone $query;
        $payments = $query->orderBy('created_at', 'desc')->paginate(20);

        // Calculate payment statistics (scoped for staff)
        $totalPayments = (clone $statsBase)->count();
        $paidPayments = (clone $statsBase)->where('status', 'paid')->count();
        $pendingPayments = (clone $statsBase)->where('status', 'pending')->count();
        $failedPayments = (clone $statsBase)->where('status', 'failed')->count();

        return view('dashboard.payments.index', compact('payments', 'totalPayments', 'paidPayments', 'pendingPayments', 'failedPayments'));
    }

    public function show(Payment $payment)
    {
        $payment->load(['appointment.service', 'appointment.staff.user', 'customer']);
        if ($payment->appointment) {
            $this->authorizeAppointment($payment->appointment);
        }
        return view('dashboard.payments.show', compact('payment'));
    }

    public function createForAppointment($appointment)
    {
        // If it's not an instance of Appointment, try to find it
        if (!$appointment instanceof Appointment) {
            $appointment = Appointment::findOrFail($appointment);
        }

        $this->authorizeAppointment($appointment);

        // Payment can only be created after service is completed
        if ($appointment->status !== 'completed') {
            return redirect()->route('dashboard.appointments.index')
                ->with('error', 'Payment can only be processed after the service is completed.');
        }

        // Check if payment already exists
        if ($appointment->payment) {
            return redirect()->route('dashboard.payments.show', $appointment->payment)
                ->with('info', 'A payment already exists for this appointment.');
        }

        return view('dashboard.payments.create', compact('appointment'));
    }

    /**
     * Validate payment data alignment
     */
    protected function validatePaymentData($appointment, $requestData)
    {
        $currentDateTime = now();
        $appointmentDate = $appointment->start_datetime;

        // Check if trying to mark as paid before appointment date
        if (isset($requestData['status']) && $requestData['status'] === 'paid' && $currentDateTime->lt($appointmentDate)) {
            $formattedDate = $appointmentDate->format('M j, Y g:i A');
            return [
                'success' => false,
                'message' => "Cannot mark payment as paid before the appointment date ($formattedDate)."
            ];
        }

        // Check if payment amount matches appointment total
        if (isset($requestData['amount']) && $appointment->total_amount != $requestData['amount']) {
            return [
                'success' => false,
                'message' => 'Payment amount does not match the appointment total.'
            ];
        }

        // Check if appointment is assigned to a staff member
        if (!$appointment->staff_id) {
            return [
                'success' => false,
                'message' => 'Appointment must be assigned to a staff member before payment.'
            ];
        }

        // Check if appointment has services
        if (!$appointment->service_id) {
            return [
                'success' => false,
                'message' => 'Appointment must have a service assigned before payment.'
            ];
        }

        return ['success' => true];
    }

    public function store(Request $request)
    {
        $rules = [
            'appointment_id' => 'required|exists:appointments,id',
            'method' => 'required|in:cash,gcash,bank_transfer,online',
            'amount' => 'required|numeric|min:0',
            'customer_payment' => 'nullable|numeric|min:0',
            'reference_number' => 'nullable|string|max:100',
            'payment_details' => 'nullable|array',
            'notes' => 'nullable|string',
            'status' => 'required|in:pending,paid'
        ];

        // Require customer_payment for cash payments
        if ($request->input('method') === 'cash') {
            $rules['customer_payment'] = 'required|numeric|min:' . $request->amount;
        }

        $request->validate($rules);

        $appointment = Appointment::with(['payment', 'service', 'staff'])->findOrFail($request->appointment_id);
        $this->authorizeAppointment($appointment);

        // Payment can only be created after service is completed
        if ($appointment->status !== 'completed') {
            return back()->with('error', 'Payment can only be processed after the service is completed.');
        }

        // Check if payment already exists and is already paid
        if ($appointment->payment && $appointment->payment->isPaid()) {
            return back()->with('error', 'This appointment already has a paid payment.');
        }

        // Validate payment data alignment
        $validation = $this->validatePaymentData($appointment, $request->all());
        if (!$validation['success']) {
            return back()->with('error', $validation['message']);
        }

        try {
            DB::beginTransaction();

            // Calculate change for cash payments
            $customerPayment = $request->customer_payment;
            $changeAmount = null;
            if ($request->input('method') === 'cash' && $customerPayment) {
                $changeAmount = max(0, $customerPayment - $request->amount);
            }

            $paymentData = [
                'appointment_id' => $appointment->id,
                'customer_id' => $appointment->customer_id,
                'amount' => $request->amount,
                'customer_payment' => $customerPayment,
                'change_amount' => $changeAmount,
                'method' => $request->input('method'),
                'reference_number' => $request->reference_number,
                'payment_details' => $request->payment_details ?? [],
                'status' => $request->status,
                'notes' => $request->notes,
                'paid_at' => $request->status === 'paid' ? now() : null
            ];

            if ($appointment->payment) {
                // Update existing payment
                $payment = $appointment->payment;
                $payment->update($paymentData);
            } else {
                // Create new payment
                $payment = Payment::create($paymentData);
            }

            // Update appointment payment method
            $appointment->update([
                'payment_method' => $request->input('method')
            ]);

            // If payment is marked as paid, create commission
            if ($request->status === 'paid') {
                $this->createCommission($appointment, $payment);
            }

            DB::commit();

            return redirect()->route('dashboard.payments.show', $payment)
                ->with('success', 'Payment recorded successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment recording failed: ' . $e->getMessage());

            return back()->with('error', 'Failed to record payment. Please try again.');
        }
    }

    public function updateStatus(Request $request, Payment $payment)
    {
        $request->validate([
            'status' => 'required|in:pending,paid,failed,refunded',
            'reference_number' => 'nullable|string|max:100',
            'cancellation_reason' => 'required_if:status,failed,refunded|nullable|string|max:255'
        ]);

        $appointment = $payment->appointment->load('service', 'staff');
        $this->authorizeAppointment($appointment);

        // If payment is being marked as paid, ensure it's not before the appointment date
        if ($request->status === 'paid' && now()->lt($appointment->start_datetime)) {
            $formattedDate = $appointment->start_datetime->format('M j, Y g:i A');
            return back()->with('error', "Cannot mark payment as paid before the appointment date ($formattedDate).");
        }

        // Only allow updating payment status to paid if the appointment is completed
        if ($request->status === 'paid' && $appointment->status !== 'completed') {
            return back()->with('error', 'Cannot mark payment as paid because the appointment is not yet completed.');
        }

        DB::transaction(function () use ($request, $payment) {
            $oldStatus = $payment->status;
            $newStatus = $request->status;

            // Update payment status properly
            $updateData = [
                'status' => $newStatus,
                'reference_number' => $request->reference_number ?? $payment->reference_number,
            ];

            // Set paid_at when status changes to paid
            if ($newStatus === 'paid' && $oldStatus !== 'paid') {
                $updateData['paid_at'] = now();
            } elseif ($newStatus !== 'paid') {
                // Clear paid_at if status changes from paid to something else
                $updateData['paid_at'] = null;
            }

            // Update notes if provided
            if ($request->notes) {
                $updateData['notes'] = $request->notes;
            }

            $payment->update($updateData);
            
            // If status changed, notify the customer's user account
            if ($oldStatus !== $newStatus && $payment->customer && $payment->customer->user) {
                $customerUser = $payment->customer->user;
                $message = "Your payment status has been updated to: " . ucfirst($newStatus);
                Notification::createNotification(
                    $customerUser->id,
                    'payment_status_update',
                    [
                        'payment_id' => $payment->id,
                        'appointment_id' => $payment->appointment_id,
                        'message' => $message,
                        'icon' => 'fa-credit-card',
                        'url' => route('customer.appointments.show', $payment->appointment_id),
                    ]
                );
                $customerUser->notify(new PaymentStatusUpdated($payment, $message));
            }

            // Update appointment & commission based on payment status
            $appointment = $payment->appointment;
            if ($newStatus === 'paid') {
                if (in_array($appointment->status, ['in_progress', 'completed'])) {
                    $appointment->update(['status' => 'completed']);
                }
                $this->createCommission($appointment, $payment);
            } elseif (in_array($newStatus, ['failed', 'refunded'], true)) {
                Commission::where('appointment_id', $appointment->id)
                    ->pending()
                    ->update(['status' => 'cancelled']);

                if ($request->cancellation_reason) {
                    $currentNotes = $appointment->notes ? $appointment->notes . "\n" : '';
                    $appointment->update([
                        'notes' => $currentNotes . "Payment {$newStatus}: " . $request->cancellation_reason
                    ]);
                }
            }
        });

        return back()->with('success', 'Payment status updated successfully!');
    }

    public function edit(Payment $payment)
    {
        $payment->load(['appointment', 'customer']);
        if ($payment->appointment) {
            $this->authorizeAppointment($payment->appointment);
        }
        return view('dashboard.payments.edit', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        $request->validate([
            'method' => 'required|in:cash,gcash,bank_transfer,online',
            'amount' => 'required|numeric|min:0',
            'reference_number' => 'nullable|string|max:100',
            'payment_details' => 'nullable|array',
            'status' => 'required|in:pending,paid,failed,refunded',
            'cancellation_reason' => 'required_if:status,failed,refunded|nullable|string|max:255',
            'notes' => 'nullable|string'
        ]);

        $appointment = $payment->appointment->load('service', 'staff');
        $this->authorizeAppointment($appointment);

        $validation = $this->validatePaymentData($appointment, $request->all());
        if (!$validation['success']) {
            return back()->with('error', $validation['message']);
        }

        if ($request->status === 'paid' && now()->lt($appointment->start_datetime)) {
            $formattedDate = $appointment->start_datetime->format('M j, Y g:i A');
            return back()->with('error', "Cannot mark payment as paid before the appointment date ($formattedDate).");
        }

        if ($request->status === 'paid' && $appointment->status !== 'completed') {
            return back()->with('error', 'Cannot mark payment as paid because the appointment is not yet completed.');
        }

        DB::beginTransaction();

        try {
            $notes = $request->notes;
            if ($request->cancellation_reason && in_array($request->status, ['failed', 'refunded'], true)) {
                $notes = trim(($notes ? $notes . "\n" : '') . ucfirst($request->status) . ': ' . $request->cancellation_reason);
            }

            $payment->update([
                'method' => $request->input('method'),
                'amount' => $request->amount,
                'reference_number' => $request->reference_number,
                'payment_details' => $request->payment_details ?? $payment->payment_details ?? [],
                'status' => $request->status,
                'notes' => $notes,
                'paid_at' => $request->status === 'paid' ? ($payment->paid_at ?? now()) : null
            ]);

            $appointment->update(['payment_method' => $request->input('method')]);

            if ($request->status === 'paid' && $appointment->status === 'completed') {
                $this->createCommission($appointment, $payment);
            } elseif (in_array($request->status, ['failed', 'refunded'], true)) {
                Commission::where('appointment_id', $appointment->id)
                    ->pending()
                    ->update(['status' => 'cancelled']);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to update payment: ' . $e->getMessage());
        }

        return redirect()->route('dashboard.payments.show', $payment)
            ->with('success', 'Payment updated successfully!');
    }

    public function createCommission(Appointment $appointment, Payment $payment)
    {
        $existingCommission = Commission::where('appointment_id', $appointment->id)
            ->where('status', '!=', 'cancelled')
            ->first();
        if ($existingCommission) {
            return;
        }

        if ($appointment->status !== 'completed' || $payment->status !== 'paid' || !$appointment->staff_id) {
            return;
        }

        $salonSettings = SalonSetting::getSettings();
        $commissionRate = $salonSettings->default_commission_rate;
        if ($commissionRate === null) {
            return;
        }

        try {
            $commissionAmount = ($commissionRate / 100) * $payment->amount;

            $commission = Commission::create([
                'appointment_id' => $appointment->id,
                'staff_id' => $appointment->staff_id,
                'service_amount' => $payment->amount,
                'commission_rate' => $commissionRate,
                'amount' => $commissionAmount,
                'status' => 'pending'
            ]);

            \Illuminate\Support\Facades\Log::info('Commission created successfully', [
                'appointment_id' => $appointment->id,
                'commission_id' => $commission->id,
                'amount' => $commissionAmount
            ]);
        } catch (\Exception $e) {
            Log::error('Commission creation failed: ' . $e->getMessage(), [
                'appointment_id' => $appointment->id,
                'payment_id' => $payment->id,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}