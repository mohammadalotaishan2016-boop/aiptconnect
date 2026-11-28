<?php

namespace Modules\TaskOps\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkItemReview extends Model
{
    protected $table = 'task_ops_work_item_reviews';

    protected $fillable = [
        'work_item_id',
        'reviewer_id',
        'score',
        'comment',
    ];

    public function workItem(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class, 'work_item_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
