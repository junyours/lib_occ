<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class BorrowerNotificationController extends Controller
{
    /**
     * Get all notifications for the authenticated borrower.
     * Unread notifications appear first, then newest first.
     */
    public function index(Request $request)
    {
        $notifications = Notification::where('user_id', $request->user()->id)
            ->orderBy('is_read', 'asc')      // unread first
            ->orderBy('created_at', 'desc')  // newest first
            ->get(['id', 'type', 'title', 'message', 'data', 'is_read', 'created_at']);

        return response()->json($notifications);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead($id, Request $request)
    {
        $notification = Notification::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        return response()->json(['message' => 'Notification marked as read']);
    }

    /**
     * Mark all notifications as read for the authenticated borrower.
     */
    public function markAllAsRead(Request $request)
    {
        $updated = Notification::markAllAsReadForUser($request->user()->id);

        return response()->json([
            'message' => "{$updated} notification(s) marked as read",
        ]);
    }
}