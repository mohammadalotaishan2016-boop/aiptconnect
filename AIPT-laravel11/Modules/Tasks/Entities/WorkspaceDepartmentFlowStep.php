<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WorkspaceDepartmentFlowStep extends Model
{
    protected $table = 'tasks_workspace_department_flow_steps';

    protected $fillable = [
        'workspace_id',
        'department_id',
        'position',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    public function approvers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tasks_workspace_department_flow_step_approvers', 'step_id', 'user_id')
            ->withTimestamps();
    }
}

