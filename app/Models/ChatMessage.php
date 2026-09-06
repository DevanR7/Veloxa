<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    use HasFactory;

    protected $table = 'chat_messages';

    protected $fillable = [
        'thread_id',
        'sender_type',
        'sender_id',
        'message',
        'attachments',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'attachments' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    protected $appends = [
        'sender_name',
        'sender_avatar',
    ];

    public function thread(): BelongsTo
    {
        return $this->belongsTo(ChatThread::class, 'thread_id', 'id');
    }

    public function getSenderNameAttribute(): string
    {
        if ($this->sender_type === 'admin') {
            $admin = User::find($this->sender_id);
            return $admin ? $admin->full_name : 'Admin Support';
        }

        $clientUser = ClientUser::find($this->sender_id);
        return $clientUser ? $clientUser->name : 'Client User';
    }

    public function getSenderAvatarAttribute(): string
    {
        if ($this->sender_type === 'admin') {
            $admin = User::find($this->sender_id);
            return $admin ? $admin->avatar_url : "https://ui-avatars.com/api/?name=Admin&color=7F9CF5&background=EBF4FF";
        }

        $clientUser = ClientUser::find($this->sender_id);
        return $clientUser ? $clientUser->avatar_url : "https://ui-avatars.com/api/?name=Client&color=7F9CF5&background=EBF4FF";
    }
}
