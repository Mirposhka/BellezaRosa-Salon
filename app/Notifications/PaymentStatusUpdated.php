<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentStatusUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public $payment;
    public $message;

    public function __construct(Payment $payment, string $message)
    {
        $this->payment = $payment;
        $this->message = $message;
    }

    public function via(object $notifiable): array
    {
        // In-app notifications are written via App\Models\Notification::createNotification()
        return !empty($notifiable->email) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appointment = $this->payment->appointment->load('service', 'staff.user');
        $isCustomer = method_exists($notifiable, 'isCustomer') && $notifiable->isCustomer();

        $subject = match ($this->payment->status) {
            'paid' => 'Payment Confirmed - ' . config('app.name'),
            'failed' => 'Payment Failed - ' . config('app.name'),
            'refunded' => 'Payment Refunded - ' . config('app.name'),
            default => 'Payment Status Updated - ' . config('app.name'),
        };

        return (new MailMessage)
            ->subject($subject)
            ->markdown('emails.payment-status-updated', [
                'payment' => $this->payment,
                'appointment' => $appointment,
                'notifiable' => $notifiable,
                'status' => $this->payment->status,
                'message' => $this->message,
                'appointmentUrl' => $isCustomer
                    ? route('customer.appointments.show', $appointment->id)
                    : route('dashboard.appointments.show', $appointment->id),
                'paymentUrl' => $isCustomer
                    ? route('customer.appointments.show', $appointment->id)
                    : route('dashboard.payments.show', $this->payment->id),
            ]);
    }
}
