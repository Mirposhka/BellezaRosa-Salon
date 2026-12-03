<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'sender_id',
        'receiver_id',
        'appointment_id',
        'message',
        'is_read',
        'read_at'
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime'
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    // Mark as read
    public function markAsRead()
    {
        if (!$this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now()
            ]);
        }
    }

    // Scope for unread messages
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    // Scope for conversation between two users
    public function scopeBetweenUsers($query, $user1, $user2)
    {
        return $query->where(function ($outer) use ($user1, $user2) {
            $outer->where(function ($q) use ($user1, $user2) {
                $q->where('sender_id', $user1)
                  ->where('receiver_id', $user2);
            })->orWhere(function ($q) use ($user1, $user2) {
                $q->where('sender_id', $user2)
                  ->where('receiver_id', $user1);
            });
        });
    }
}