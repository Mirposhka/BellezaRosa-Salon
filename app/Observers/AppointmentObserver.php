<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;

class AppointmentObserver
{
    public function creating(Appointment $appointment): void
    {
        if (!$appointment->end_datetime && $appointment->start_datetime) {
            $duration = Service::find($appointment->service_id)?->duration_minutes ?? 60;
            $appointment->end_datetime = $appointment->start_datetime->copy()->addMinutes($duration);
        }
    }

    public function updated(Appointment $appointment): void
    {
        if (!$appointment->isDirty('status')) {
            return;
        }

        if ($appointment->status === 'completed') {
            $customer = Customer::find($appointment->customer_id);
            if ($customer) {
                $customer->increment('total_visits');
                $customer->increment('total_spent', $appointment->total_amount);
                $customer->update(['last_visit' => $appointment->start_datetime]);
            }
            return;
        }

        if (in_array($appointment->status, ['cancelled', 'failed'], true)) {
            $payment = Payment::where('appointment_id', $appointment->id)->first();
            if ($payment && $payment->status === 'pending') {
                $payment->update([
                    'status' => $appointment->status === 'cancelled' ? 'cancelled' : 'failed',
                ]);
            }

            Commission::where('appointment_id', $appointment->id)
                ->pending()
                ->update(['status' => 'cancelled']);
        }
    }
}
