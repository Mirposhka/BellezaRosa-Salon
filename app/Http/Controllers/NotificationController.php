<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();
        return $user;
    }

    public function index()
    {
        $user = $this->user();
        $notifications = $user->notifications()->orderByDesc('created_at')->paginate(20);

        $user->unreadNotifications()->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead($notificationId)
    {
        $notification = $this->user()->notifications()->find($notificationId);

        if ($notification && $notification->unread()) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'unread_count' => $this->user()->unreadNotifications()->count(),
        ]);
    }

    public function markAllRead(Request $request)
    {
        $this->user()->unreadNotifications()->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function unreadCount()
    {
        return response()->json([
            'unread_count' => $this->user()->unreadNotifications()->count(),
        ]);
    }

    public function latest()
    {
        $user = $this->user();
        $notifications = $user->notifications()->orderByDesc('created_at')->take(10)->get();

        return response()->json([
            'html' => view('partials.notifications.list', [
                'notifications' => $notifications,
            ])->render(),
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }
}
