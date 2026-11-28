<?php

namespace Modules\Tasks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskDepartment extends Model
{
    public $timestamps = false;
    protected $table = 'tasks_task_departments';
    protected $fillable = ['task_id', 'department_id'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }
}
