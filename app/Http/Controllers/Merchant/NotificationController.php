<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\MerchantNotification;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    /**
     * Get recent notifications for the dropdown (AJAX).
     */
    public function recent(): JsonResponse
    {
        $merchantId = auth()->guard('merchant')->id();

        $notifications = MerchantNotification::where('merchant_id', $merchantId)
            ->latest()
            ->take(10)
            ->get(['id', 'title', 'message', 'type', 'icon', 'is_read', 'link', 'created_at']);

        $unreadCount = MerchantNotification::where('merchant_id', $merchantId)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'notifications' => $notifications->map(function ($n) {
                return [
                    'id' => $n->id,
                    'title' => $n->title,
                    'message' => $n->message,
                    'type' => $n->type,
                    'icon' => $n->icon ?? $this->getDefaultIcon($n->type),
                    'is_read' => $n->is_read,
                    'link' => $n->link,
                    'time_ago' => $n->created_at->diffForHumans(),
                ];
            }),
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(int $id): JsonResponse
    {
        $notification = MerchantNotification::where('merchant_id', auth()->guard('merchant')->id())
            ->findOrFail($id);

        $notification->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(): JsonResponse
    {
        MerchantNotification::where('merchant_id', auth()->guard('merchant')->id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    /**
     * Get default icon based on notification type.
     */
    private function getDefaultIcon(string $type): string
    {
        return match ($type) {
            'success' => 'fas fa-check-circle',
            'warning' => 'fas fa-exclamation-triangle',
            'error' => 'fas fa-times-circle',
            default => 'fas fa-info-circle',
        };
    }
}
