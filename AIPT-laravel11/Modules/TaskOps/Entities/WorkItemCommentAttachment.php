<?php

namespace Modules\TaskOps\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkItemCommentAttachment extends Model
{
    protected $table = 'task_ops_work_item_comment_attachments';

    protected $fillable = [
        'comment_id',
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

    public function comment(): BelongsTo
    {
        return $this->belongsTo(WorkItemComment::class, 'comment_id');
    }

    public function isAudio(): bool
    {
        if ($this->is_voice) {
            return true;
        }

        $m = strtolower((string) $this->mime_type);

        return str_starts_with($m, 'audio/')
            || in_array($m, ['video/webm', 'application/ogg'], true);
    }
}
