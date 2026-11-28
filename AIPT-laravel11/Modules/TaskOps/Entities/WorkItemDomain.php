<?php

namespace Modules\TaskOps\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkItemDomain extends Model
{
    protected $table = 'task_ops_work_item_domains';

    protected $fillable = [
        'work_item_id',
        'domain',
        'done_at',
    ];

    protected $casts = [
        'done_at' => 'datetime',
    ];

    public function isDone(): bool
    {
        return $this->done_at !== null;
    }

    public function workItem(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class, 'work_item_id');
    }
}
