<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    private function buildConversations(User $user)
    {
        $partnerIds = Message::where('sender_id', $user->id)
            ->orWhere('receiver_id', $user->id)
            ->get(['sender_id', 'receiver_id'])
            ->map(fn ($m) => $m->sender_id === $user->id ? $m->receiver_id : $m->sender_id)
            ->unique()
            ->values();

        $partners = User::whereIn('id', $partnerIds)->get()->keyBy('id');

        return $partnerIds->map(function ($otherId) use ($user, $partners) {
            $otherUser = $partners->get($otherId);
            if (!$otherUser) {
                return null;
            }

            $lastMessage = Message::betweenUsers($user->id, $otherUser->id)
                ->latest()
                ->first();

            $unreadCount = Message::betweenUsers($user->id, $otherUser->id)
                ->where('receiver_id', $user->id)
                ->unread()
                ->count();

            return [
                'user' => $otherUser,
                'last_message' => $lastMessage,
                'unread_count' => $unreadCount,
                'last_message_time' => $lastMessage?->created_at,
            ];
        })->filter()->sortByDesc('last_message_time')->values();
    }

    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $conversations = $this->buildConversations($user);

        return view('messages.index', compact('conversations'));
    }

    public function getConversation(User $user)
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        Message::betweenUsers($currentUser->id, $user->id)
            ->where('receiver_id', $currentUser->id)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        $messages = Message::betweenUsers($currentUser->id, $user->id)
            ->with(['sender', 'receiver'])
            ->orderBy('created_at', 'asc')
            ->get();

        $appointments = Appointment::where(function ($query) use ($currentUser) {
            $query->where('customer_id', $currentUser->customer?->id)
                ->orWhere('staff_id', $currentUser->staff?->id);
        })
            ->where(function ($query) use ($user) {
                $query->where('customer_id', $user->customer?->id)
                    ->orWhere('staff_id', $user->staff?->id);
            })
            ->whereIn('status', ['scheduled', 'confirmed', 'in_progress'])
            ->with('service')
            ->orderBy('start_datetime', 'desc')
            ->get();

        $conversations = $this->buildConversations($currentUser);

        return view('messages.index', compact('conversations', 'messages', 'user', 'appointments'));
    }

    public function refreshConversation(User $user)
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        Message::betweenUsers($currentUser->id, $user->id)
            ->where('receiver_id', $currentUser->id)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        $messages = Message::betweenUsers($currentUser->id, $user->id)
            ->with(['sender', 'receiver'])
            ->orderBy('created_at', 'asc')
            ->get();

        $html = $messages->map(fn ($message) => view('messages.partials.message', compact('message'))->render())->implode('');

        return response($html, 200, ['Content-Type' => 'text/html']);
    }

    // Parameter name MUST match route {user}
    public function sendMessage(Request $request, User $user)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'appointment_id' => 'nullable|exists:appointments,id',
        ]);

        $message = Message::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $user->id,
            'appointment_id' => $request->appointment_id,
            'message' => $request->message,
        ]);

        $preview = strlen($request->message) > 100
            ? substr($request->message, 0, 100) . '...'
            : $request->message;

        Notification::createNotification(
            $user->id,
            'message',
            [
                'sender_id' => Auth::id(),
                'sender_name' => Auth::user()->full_name,
                'message' => Auth::user()->full_name . ': ' . $preview,
                'message_preview' => $preview,
                'message_id' => $message->id,
                'icon' => 'fa-envelope',
                'url' => route('messages.conversation', Auth::id()),
            ]
        );

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message->load('sender'),
                'html' => view('messages.partials.message', ['message' => $message])->render(),
            ]);
        }

        return redirect()->back()->with('success', 'Message sent!');
    }

    public function getUnreadCount()
    {
        /** @var User $user */
        $user = Auth::user();
        return response()->json([
            'unread_messages' => $user->unread_messages_count,
            'unread_notifications' => $user->unread_notifications_count,
            'total_unread' => $user->total_unread_count,
        ]);
    }

    public function markAllAsRead()
    {
        /** @var User $user */
        $user = Auth::user();

        Message::where('receiver_id', $user->id)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        Notification::where('user_id', $user->id)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json(['success' => true]);
    }

    public function getNotifications()
    {
        /** @var User $user */
        $user = Auth::user();
        $notifications = $user->customNotifications()
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('partials.notifications.list', compact('notifications'));
    }
}
