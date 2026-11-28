<?php

namespace Modules\TaskOps\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatAttachment extends Model
{
    protected $table = 'task_ops_chat_attachments';

    protected $fillable = [
        'message_id',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
        'is_voice',
    ];

    protected $casts = [
        'is_voice' => 'boolean',
        'size_bytes' => 'integer',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'message_id');
    }

    public function isAudio(): bool
    {
        if ($this->is_voice) {
            return true;
        }
        if (! $this->mime_type) {
            return false;
        }
        return str_starts_with($this->mime_type, 'audio/');
    }
}

