<?php

namespace Modules\TaskOps\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkItemChecklistItem extends Model
{
    protected $table = 'task_ops_work_item_checklist_items';

    protected $fillable = [
        'work_item_id',
        'label',
        'position',
        'done_at',
        'done_by',
    ];

    protected $casts = [
        'done_at' => 'datetime',
    ];

    public function workItem(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class, 'work_item_id');
    }

    public function doneByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
