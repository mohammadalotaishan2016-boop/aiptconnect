<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskDepartmentFlowApproval extends Model
{
    protected $table = 'tasks_task_department_flow_approvals';

    protected $fillable = [
        'task_id',
        'from_step_id',
        'to_step_id',
        'approved_by',
        'approved_at',
        'note',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function fromStep(): BelongsTo
    {
        return $this->belongsTo(WorkspaceDepartmentFlowStep::class, 'from_step_id');
    }

    public function toStep(): BelongsTo
    {
        return $this->belongsTo(WorkspaceDepartmentFlowStep::class, 'to_step_id');
    }
}

