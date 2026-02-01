<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $fillable = [
        'user_id',
        'email_reminders',
        'in_app_notifications',
        'lead_assigned',
        'lead_activity',
        'communication_logged',
        'stage_changed',
        'deal_closed',
        'quiet_hours_start',
        'quiet_hours_end',
    ];

    protected $casts = [
        'email_reminders' => 'boolean',
        'in_app_notifications' => 'boolean',
        'lead_assigned' => 'boolean',
        'lead_activity' => 'boolean',
        'communication_logged' => 'boolean',
        'stage_changed' => 'boolean',
        'deal_closed' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isInQuietHours(): bool
    {
        if (!$this->quiet_hours_start || !$this->quiet_hours_end) {
            return false;
        }

        $now = now()->hour;

        if ($this->quiet_hours_start < $this->quiet_hours_end) {
            return $now >= $this->quiet_hours_start && $now < $this->quiet_hours_end;
        } else {
            // Quiet hours span midnight
            return $now >= $this->quiet_hours_start || $now < $this->quiet_hours_end;
        }
    }

    public function shouldNotify(string $eventType): bool
    {
        if (!$this->in_app_notifications) {
            return false;
        }

        if ($this->isInQuietHours()) {
            return false;
        }

        return match($eventType) {
            'lead_assigned' => $this->lead_assigned,
            'lead_activity' => $this->lead_activity,
            'communication' => $this->communication_logged,
            'stage_change' => $this->stage_changed,
            'deal_closed' => $this->deal_closed,
            default => true,
        };
    }
}
