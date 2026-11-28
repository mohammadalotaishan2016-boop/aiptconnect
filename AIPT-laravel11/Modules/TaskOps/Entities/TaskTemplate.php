<?php

namespace Modules\TaskOps\Entities;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TaskTemplate extends Model
{
    protected $table = 'task_ops_task_templates';

    protected $fillable = [
        'department_id',
        'name',
        'default_title',
        'default_description',
        'default_priority',
        'default_work_domain',
        'due_relative_minutes',
        'expected_duration_minutes',
        'require_assignee',
        'checklist_template_id',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'require_assignee' => 'boolean',
        'is_active' => 'boolean',
        'due_relative_minutes' => 'integer',
        'expected_duration_minutes' => 'integer',
        'sort_order' => 'integer',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }

    public function workItems(): HasMany
    {
        return $this->hasMany(WorkItem::class, 'task_template_id');
    }

    public function checklistLines(): HasMany
    {
        return $this->hasMany(TaskTemplateChecklistLine::class, 'task_template_id')->orderBy('position');
    }

    public function recurringSeries(): HasOne
    {
        return $this->hasOne(RecurringTaskSeries::class, 'task_template_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Templates visible when creating a task: global + caller's department.
     */
    public function scopeForUserVisibility(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $did = $user->department_id;

        return $query->where('is_active', true)->where(function (Builder $q) use ($did) {
            $q->whereNull('department_id');
            if ($did) {
                $q->orWhere('department_id', $did);
            }
        });
    }

    /**
     * Options for the work-item create form: managers see every active template;
     * everyone else uses {@see scopeForUserVisibility} (active + global or own department).
     */
    public function scopeForWorkItemCreateForm(Builder $query, User $user): Builder
    {
        if ($user->can('taskops-task-template-manage')) {
            return $query->where('is_active', true);
        }

        return $query->forUserVisibility($user);
    }

    public function isUsableBy(User $user): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->department_id === null) {
            return true;
        }

        return (int) $user->department_id === (int) $this->department_id;
    }

    /**
     * Whether this template may be submitted on work-item create (must align with {@see scopeForWorkItemCreateForm}).
     */
    public function isSelectableForWorkItemCreation(User $user): bool
    {
        if ($user->can('taskops-task-template-manage') && $this->is_active) {
            return true;
        }

        return $this->isUsableBy($user);
    }
}
