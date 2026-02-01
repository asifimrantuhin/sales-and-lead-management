<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\User;

class NotificationService
{
    /**
     * Create a notification
     */
    public function createNotification(
        User $user,
        string $title,
        string $message,
        string $type = 'info',
        array $metadata = []
    ): Notification {
        return Notification::create([
            'user_id' => $user->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'action_type' => $metadata['action_type'] ?? null,
            'action_id' => $metadata['action_id'] ?? null,
            'action_url' => $metadata['action_url'] ?? null,
        ]);
    }

    /**
     * Create notification with preference check
     */
    public function notifyUser(
        User $user,
        string $title,
        string $message,
        string $eventType,
        array $metadata = []
    ): ?Notification {
        $preference = $this->getPreferences($user);

        if (!$preference->shouldNotify($eventType)) {
            return null;
        }

        return $this->createNotification($user, $title, $message, 'info', $metadata);
    }

    /**
     * Notify multiple users
     */
    public function notifyUsers(
        array $userIds,
        string $title,
        string $message,
        string $eventType,
        array $metadata = []
    ): array {
        $notifications = [];

        foreach ($userIds as $userId) {
            $user = User::find($userId);
            if (!$user) continue;

            $notification = $this->notifyUser($user, $title, $message, $eventType, $metadata);
            if ($notification) {
                $notifications[] = $notification;
            }
        }

        return $notifications;
    }

    /**
     * Get user notifications
     */
    public function getUserNotifications(User $user, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = $user->notifications()
            ->orderBy('created_at', 'desc');

        // Filter by read status
        if (isset($filters['read'])) {
            if ($filters['read'] === 'unread') {
                $query->where('read', false);
            } elseif ($filters['read'] === 'read') {
                $query->where('read', true);
            }
        }

        // Filter by type
        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->paginate($filters['per_page'] ?? 20);
    }

    /**
     * Get unread count
     */
    public function getUnreadCount(User $user): int
    {
        return $user->notifications()->where('read', false)->count();
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(int $notificationId): ?Notification
    {
        $notification = Notification::find($notificationId);
        if ($notification) {
            $notification->markAsRead();
        }
        return $notification;
    }

    /**
     * Mark all as read
     */
    public function markAllAsRead(User $user): int
    {
        return $user->notifications()
            ->where('read', false)
            ->update([
                'read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Delete notification
     */
    public function deleteNotification(int $notificationId): bool
    {
        $notification = Notification::find($notificationId);
        return $notification ? $notification->delete() : false;
    }

    /**
     * Clear all notifications
     */
    public function clearAll(User $user): int
    {
        return $user->notifications()->delete();
    }

    /**
     * Get or create preferences
     */
    public function getPreferences(User $user): NotificationPreference
    {
        return NotificationPreference::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email_reminders' => true,
                'in_app_notifications' => true,
                'lead_assigned' => true,
                'lead_activity' => true,
                'communication_logged' => true,
                'stage_changed' => true,
                'deal_closed' => true,
            ]
        );
    }

    /**
     * Update preferences
     */
    public function updatePreferences(User $user, array $settings): NotificationPreference
    {
        $preferences = $this->getPreferences($user);
        $preferences->update($settings);
        return $preferences;
    }

    /**
     * Send notification on lead assigned
     */
    public function notifyLeadAssigned($lead, User $assignee): void
    {
        $this->notifyUser(
            $assignee,
            'New Lead Assigned',
            "You have been assigned a new lead: {$lead->full_name}",
            'lead_assigned',
            [
                'action_type' => 'lead',
                'action_id' => $lead->id,
                'action_url' => "/leads/{$lead->id}",
            ]
        );
    }

    /**
     * Send notification on stage change
     */
    public function notifyStageChanged($lead, User $user, string $oldStage, string $newStage): void
    {
        $this->notifyUser(
            $lead->assignedUser,
            'Lead Stage Updated',
            "Lead {$lead->full_name} moved from {$oldStage} to {$newStage}",
            'stage_change',
            [
                'action_type' => 'lead',
                'action_id' => $lead->id,
                'action_url' => "/leads/{$lead->id}",
            ]
        );
    }

    /**
     * Send notification on deal closed
     */
    public function notifyDealClosed($lead, string $status): void
    {
        $message = $status === 'closed_won'
            ? "Deal won: {$lead->full_name} - \${$lead->value}"
            : "Deal lost: {$lead->full_name}";

        $this->notifyUser(
            $lead->assignedUser,
            'Deal Closed',
            $message,
            'deal_closed',
            [
                'action_type' => 'lead',
                'action_id' => $lead->id,
                'action_url' => "/leads/{$lead->id}",
            ]
        );
    }

    /**
     * Send reminder notification
     */
    public function notifyReminder($reminder): void
    {
        $this->notifyUser(
            $reminder->user,
            'Reminder',
            $reminder->message,
            'lead_activity',
            [
                'action_type' => 'reminder',
                'action_id' => $reminder->id,
                'action_url' => "/leads/{$reminder->lead_id}",
            ]
        );
    }
}
