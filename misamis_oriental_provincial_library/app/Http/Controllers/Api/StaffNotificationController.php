<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StaffNotificationController extends Controller
{
    /**
     * Get all notifications for the authenticated staff user.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $notifications = Notification::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($notifications);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead($id)
    {
        try {
            $notification = Notification::where('user_id', auth()->id())
                ->findOrFail($id);

            // ✅ Use the correct column name: is_read
            $notification->update(['is_read' => true]);

            return response()->json(['message' => 'Marked as read']);
        } catch (\Exception $e) {
            Log::error('markAsRead failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to mark as read'], 500);
        }
    }

    /**
     * Mark all notifications as read for the authenticated staff user.
     */
    public function markAllAsRead()
    {
        try {
            // ✅ Use the correct column name: is_read
            Notification::where('user_id', auth()->id())
                ->where('is_read', false)
                ->update(['is_read' => true]);

            return response()->json(['message' => 'All notifications marked as read']);
        } catch (\Exception $e) {
            Log::error('markAllAsRead failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to mark all as read'], 500);
        }
    }
}