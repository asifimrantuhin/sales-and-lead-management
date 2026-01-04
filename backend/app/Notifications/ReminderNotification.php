<?php

namespace App\Notifications;

use App\Models\Reminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Reminder $reminder)
    {
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reminder: ' . $this->reminder->message)
            ->line('You have a reminder: ' . $this->reminder->message)
            ->line('Lead: ' . $this->reminder->lead->full_name)
            ->action('View Lead', url('/leads/' . $this->reminder->lead->id));
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'reminder',
            'reminder_id' => $this->reminder->id,
            'message' => $this->reminder->message,
            'lead_id' => $this->reminder->lead->id,
            'lead_name' => $this->reminder->lead->full_name,
        ];
    }
}

