<?php

namespace Modules\Tasks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatAttachment extends Model
{
    protected $table = 'tasks_chat_message_attachments';

    protected $fillable = ['message_id', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'is_voice', 'duration_ms'];

    protected $casts = [
        'is_voice' => 'boolean',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'message_id');
    }

    public function isAudio(): bool
    {
        return $this->is_voice || str_starts_with((string) $this->mime_type, 'audio/');
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
