<?php

namespace Modules\TaskOps\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class WorkItemComment extends Model
{
    protected $table = 'task_ops_work_item_comments';

    protected $fillable = ['work_item_id', 'user_id', 'body'];

    protected static function booted(): void
    {
        static::deleting(function (WorkItemComment $comment) {
            $comment->loadMissing('attachments');
            foreach ($comment->attachments as $attachment) {
                Storage::disk($attachment->disk)->delete($attachment->path);
            }
        });
    }

    public function workItem(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class, 'work_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(WorkItemCommentAttachment::class, 'comment_id');
    }
}
