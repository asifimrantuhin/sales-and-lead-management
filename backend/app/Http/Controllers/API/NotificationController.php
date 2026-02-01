<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notificationService)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $filters = $request->all();

        $notifications = $this->notificationService->getUserNotifications($user, $filters);

        return response()->json([
            'data' => $notifications->items(),
            'pagination' => [
                'total' => $notifications->total(),
                'per_page' => $notifications->perPage(),
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
            ],
        ]);
    }

    public function getUnreadCount(Request $request)
    {
        $user = $request->user();
        $count = $this->notificationService->getUnreadCount($user);

        return response()->json(['unread_count' => $count]);
    }

    public function markAsRead(Request $request, $notificationId)
    {
        $user = $request->user();
        $notification = $user->notifications()->find($notificationId);

        if (!$notification) {
            return response()->json(['message' => 'Notification not found'], 404);
        }

        $this->notificationService->markAsRead($notificationId);

        return response()->json(['message' => 'Notification marked as read']);
    }

    public function markAllAsRead(Request $request)
    {
        $user = $request->user();
        $count = $this->notificationService->markAllAsRead($user);

        return response()->json([
            'message' => "Marked {$count} notification(s) as read",
            'marked' => $count,
        ]);
    }

    public function delete(Request $request, $notificationId)
    {
        $user = $request->user();
        $notification = $user->notifications()->find($notificationId);

        if (!$notification) {
            return response()->json(['message' => 'Notification not found'], 404);
        }

        $this->notificationService->deleteNotification($notificationId);

        return response()->json(['message' => 'Notification deleted']);
    }

    public function clearAll(Request $request)
    {
        $user = $request->user();
        $count = $this->notificationService->clearAll($user);

        return response()->json([
            'message' => "Cleared {$count} notification(s)",
            'cleared' => $count,
        ]);
    }

    public function getPreferences(Request $request)
    {
        $user = $request->user();
        $preferences = $this->notificationService->getPreferences($user);

        return response()->json(['data' => $preferences]);
    }

    public function updatePreferences(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'email_reminders' => 'boolean',
            'in_app_notifications' => 'boolean',
            'lead_assigned' => 'boolean',
            'lead_activity' => 'boolean',
            'communication_logged' => 'boolean',
            'stage_changed' => 'boolean',
            'deal_closed' => 'boolean',
            'quiet_hours_start' => 'nullable|integer|between:0,23',
            'quiet_hours_end' => 'nullable|integer|between:0,23',
        ]);

        $preferences = $this->notificationService->updatePreferences($user, $validated);

        return response()->json([
            'data' => $preferences,
            'message' => 'Preferences updated successfully',
        ]);
    }
}
