@extends('layouts.app')

@section('title', 'Messages - Belleza Rosa')

@section('content')
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl border border-zinc-200 overflow-hidden">
                <!-- Header -->
                <div class="border-b border-zinc-200 bg-white px-5 py-3.5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-zinc-900">Messages</h2>
                        <div class="flex items-center space-x-3">
                            <button onclick="markAllAsRead()"
                                class="text-xs font-medium text-zinc-600 hover:text-zinc-900 px-3 py-1.5 rounded-lg border border-zinc-200 hover:bg-zinc-50 transition-colors">
                                Mark all read
                            </button>
                            <a href="{{ route('home') }}"
                                class="text-xs font-medium text-zinc-600 hover:text-zinc-900 px-3 py-1.5 rounded-lg hover:bg-zinc-100 transition-colors">
                                Back
                            </a>
                        </div>
                    </div>
                </div>

                <div class="flex h-[calc(100vh-200px)]">
                    <!-- Conversations List -->
                    <div class="w-1/3 border-r border-gray-200 overflow-y-auto">
                        @if ($conversations->count() > 0)
                            @foreach ($conversations as $conversation)
                                <a href="{{ route('messages.conversation', $conversation['user']) }}"
                                    class="flex items-center p-4 border-b border-gray-100 hover:bg-blue-50 transition {{ request()->route('user') && request()->route('user')->id == $conversation['user']->id ? 'bg-blue-50' : '' }}">
                                    <div class="relative">
                                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-user text-blue-600 text-xl"></i>
                                        </div>
                                        @if ($conversation['unread_count'] > 0)
                                            <span
                                                class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-6 h-6 flex items-center justify-center">
                                                {{ $conversation['unread_count'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <div class="flex justify-between items-center">
                                            <h3 class="font-semibold text-gray-900">{{ $conversation['user']->full_name }}
                                            </h3>
                                            <span class="text-xs text-gray-500">
                                                {{ $conversation['last_message_time'] ? $conversation['last_message_time']->diffForHumans() : '' }}
                                            </span>
                                        </div>
                                        @if ($conversation['last_message'])
                                            <p class="text-sm text-gray-600 truncate">
                                                {{ $conversation['last_message']->sender_id == auth()->id() ? 'You: ' : '' }}
                                                {{ $conversation['last_message']->message }}
                                            </p>
                                        @else
                                            <p class="text-sm text-gray-400">No messages yet</p>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        @else
                            <div class="p-8 text-center">
                                <i class="fas fa-comments text-4xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">No conversations yet</p>
                                <p class="text-sm text-gray-400 mt-1">Start a conversation with our staff!</p>
                            </div>
                        @endif
                    </div>

                    <!-- Messages Area -->
                    <div class="w-2/3 flex flex-col">
                        @if (request()->route('user'))
                            @include('messages.partials.conversation')
                        @else
                            <div class="flex-1 flex items-center justify-center">
                                <div class="text-center">
                                    <i class="fas fa-comment-alt text-6xl text-gray-200 mb-4"></i>
                                    <h3 class="text-xl font-semibold text-gray-400">Select a conversation</h3>
                                    <p class="text-gray-500 mt-2">Choose a conversation from the list to start messaging</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Mark all as read
        function markAllAsRead() {
            fetch('{{ route('messages.markAllRead') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update notification badge
                        updateNotificationBadge(0, 0);
                        // Reload page to reflect changes
                        location.reload();
                    }
                });
        }

        // Auto-refresh unread count every 30 seconds
        setInterval(() => {
            fetch('{{ route('messages.unreadCount') }}')
                .then(response => response.json())
                .then(data => {
                    updateNotificationBadge(data.unread_messages, data.unread_notifications);
                });
        }, 30000);

        function updateNotificationBadge(messages, notifications) {
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                const total = (messages || 0) + (notifications || 0);
                if (total > 0) {
                    badge.textContent = total > 9 ? '9+' : total;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }
        }
    </script>
@endsection
