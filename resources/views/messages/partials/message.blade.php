<div class="flex {{ $message->sender_id == auth()->id() ? 'justify-end' : 'justify-start' }}">
    <div class="max-w-xs lg:max-w-md">
        <div
            class="rounded-2xl px-4 py-2 {{ $message->sender_id == auth()->id() ? 'bg-blue-600 text-white' : 'bg-white border border-gray-200 text-gray-900' }}">
            <p class="text-sm">{{ $message->message }}</p>
        </div>
        <div
            class="text-xs text-gray-500 mt-1 {{ $message->sender_id == auth()->id() ? 'text-right' : '' }}">
            {{ $message->created_at->format('g:i A') }}
            @if ($message->sender_id == auth()->id())
                @if ($message->is_read)
                    <i class="fas fa-check-double ml-1 text-blue-500"></i>
                @else
                    <i class="fas fa-check ml-1 text-gray-400"></i>
                @endif
            @endif
        </div>
    </div>
</div>
