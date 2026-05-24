<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Display a paginated list of admin notifications.
     */
    public function index(Request $request)
    {
        $notifications = AdminNotification::where('admin_id', auth('admin')->id())
            ->latest()
            ->paginate(15);

        return view('admin.notifications.index', compact('notifications'));
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(int $id): JsonResponse
    {
        $notification = AdminNotification::where('admin_id', auth('admin')->id())
            ->findOrFail($id);

        $notification->update(['is_read' => true]);

        return response()->json(['success' => true, 'message' => 'Notification marked as read.']);
    }

    /**
     * Mark all unread notifications as read for the authenticated admin.
     */
    public function markAllAsRead(): JsonResponse
    {
        AdminNotification::where('admin_id', auth('admin')->id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true, 'message' => 'All notifications marked as read.']);
    }

    /**
     * Get recent notifications for the dropdown (AJAX).
     */
    public function recent(): JsonResponse
    {
        $adminId = auth('admin')->id();

        $notifications = AdminNotification::where('admin_id', $adminId)
            ->latest()
            ->take(10)
            ->get(['id', 'title', 'message', 'type', 'is_read', 'link', 'created_at']);

        $unreadCount = AdminNotification::where('admin_id', $adminId)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
        ]);
    }
}
