<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentStatusUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public $appointment;
    public $message;
    public $status;

    public function __construct(Appointment $appointment, string $status, string $message = '')
    {
        $this->appointment = $appointment;
        $this->status = $status;
        $this->message = $message ?: $this->getDefaultMessage($status);
    }

    protected function getDefaultMessage(string $status): string
    {
        return match (strtolower($status)) {
            'scheduled' => 'Your appointment has been scheduled successfully.',
            'confirmed' => 'Your appointment has been confirmed.',
            'in_progress' => 'Your appointment has started.',
            'completed' => 'Your appointment has been marked as completed.',
            'cancelled' => 'Your appointment has been cancelled.',
            'rescheduled' => 'Your appointment has been rescheduled.',
            'no_show' => 'You were marked as a no-show for your appointment.',
            default => 'Your appointment status has been updated.',
        };
    }

    public function via(object $notifiable): array
    {
        // In-app notifications are written via App\Models\Notification::createNotification()
        return !empty($notifiable->email) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appointment = $this->appointment->load('service', 'staff.user', 'customer.user', 'payment');
        $serviceName = $appointment->service->name ?? 'Appointment';

        $subject = match ($this->status) {
            'scheduled' => 'Appointment Scheduled: ' . $serviceName,
            'confirmed' => 'Appointment Confirmed: ' . $serviceName,
            'completed' => 'Appointment Completed: ' . $serviceName,
            'cancelled' => 'Appointment Cancelled: ' . $serviceName,
            'rescheduled' => 'Appointment Rescheduled: ' . $serviceName,
            'no_show' => 'Missed Appointment: ' . $serviceName,
            default => 'Appointment Update: ' . $serviceName,
        };

        return (new MailMessage)
            ->subject($subject)
            ->markdown('emails.appointment-status-updated', [
                'appointment' => $appointment,
                'status' => $this->status,
                'message' => $this->message,
                'notifiable' => $notifiable,
                'actionUrl' => $appointment->customer && $appointment->customer->user
                    ? route('customer.appointments.show', $appointment->id)
                    : route('dashboard.appointments.show', $appointment->id),
            ]);
    }
}
