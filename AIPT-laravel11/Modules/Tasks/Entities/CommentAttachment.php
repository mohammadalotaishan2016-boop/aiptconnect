<?php

namespace Modules\Tasks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentAttachment extends Model
{
    protected $table = 'tasks_task_comment_attachments';

    protected $fillable = ['comment_id', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'is_voice', 'duration_ms'];

    protected $casts = [
        'is_voice' => 'boolean',
    ];

    public function comment(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'comment_id');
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
