<?php

namespace App\Console\Commands;

use App\Models\Reminder;
use App\Notifications\ReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendReminderNotifications extends Command
{
    protected $signature = 'reminders:send';
    protected $description = 'Send notifications for due reminders';

    public function handle()
    {
        $reminders = Reminder::where('is_completed', false)
            ->where('remind_at', '<=', now())
            ->where('remind_at', '>=', now()->subHour())
            ->with(['user', 'lead'])
            ->get();

        foreach ($reminders as $reminder) {
            $reminder->user->notify(new ReminderNotification($reminder));
        }

        $this->info("Sent {$reminders->count()} reminder notifications.");
    }
}

