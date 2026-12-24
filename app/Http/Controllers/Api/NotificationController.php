<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // Get authenticated user's notifications
    public function index(Request $request)
    {
        $notifications = Notification::where(
            'account_id',
            $request->user()->id
        )
        ->orderBy('created_at', 'desc')
        ->paginate(10);

        return response()->json([
            'message' => 'Notifications retrieved successfully',
            'data' => $notifications,
        ], 200);
    }

    // Get unread notifications count
    public function unreadCount(Request $request)
    {
        $count = Notification::where(
            'account_id',
            $request->user()->id
        )
        ->where('is_read', false)
        ->count();

        return response()->json([
            'unread_count' => $count,
        ], 200);
    }


    // Mark one notification as read
    
public function markAsRead(Request $request, $id)
{
    $notification = Notification::findOrFail($id);

    if ($notification->account_id !== $request->user()->id) {
        return response()->json([
            'message' => 'Forbidden',
        ], 403);
    }

    $notification->update([
        'is_read' => true,
    ]);

    return response()->json([
        'message' => 'Notification marked as read successfully',
        'data' => $notification,
    ], 200);
}


    // Mark all notifications as read
    public function markAllAsRead(Request $request)
    {
        Notification::where('account_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
            ]);

        return response()->json([
            'message' => 'All notifications marked as read successfully',
        ], 200);
    }

}

