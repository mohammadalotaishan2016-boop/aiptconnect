<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tasks_tasks';

    protected $fillable = [
        'workspace_id', 'parent_task_id', 'reference', 'title', 'description',
        'status_key', 'priority', 'primary_assignee_id', 'created_by',
        'story_points', 'estimate_minutes', 'spent_minutes',
        'start_date', 'due_at', 'started_at', 'completed_at',
        'position', 'color', 'archived_at',
        'department_flow_step_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'tasks_task_workspaces', 'task_id', 'workspace_id')
            ->withTimestamps();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_task_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_task_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function primaryAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_assignee_id');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tasks_task_assignees', 'task_id', 'user_id')
            ->withPivot(['assigned_by', 'assigned_at']);
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tasks_task_watchers', 'task_id', 'user_id')
            ->withPivot(['watching_since']);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(TaskDepartment::class, 'task_id');
    }

    public function departmentFlowStep(): BelongsTo
    {
        return $this->belongsTo(WorkspaceDepartmentFlowStep::class, 'department_flow_step_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tasks_task_tag', 'task_id', 'tag_id');
    }

    public function dependencies(): HasMany
    {
        return $this->hasMany(TaskDependency::class, 'task_id');
    }

    public function reverseDependencies(): HasMany
    {
        return $this->hasMany(TaskDependency::class, 'depends_on_task_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class, 'task_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class, 'task_id');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TaskTimeEntry::class, 'task_id');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(TaskChecklist::class, 'task_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(TaskHistory::class, 'task_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(TaskLink::class, 'task_id');
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class, 'task_id');
    }

    public function chatThread(): HasOne
    {
        return $this->hasOne(ChatThread::class, 'scope_id')->where('scope', 'task');
    }

    public function scopeInWorkspace(Builder $q, int $workspaceId): Builder
    {
        return $q->where('workspace_id', $workspaceId);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull('completed_at')->whereNull('archived_at');
    }

    public function scopeForUser(Builder $q, int $userId): Builder
    {
        return $q->where(function ($qq) use ($userId) {
            $qq->where('primary_assignee_id', $userId)
               ->orWhere('created_by', $userId)
               ->orWhereHas('assignees', fn ($a) => $a->where('users.id', $userId))
               ->orWhereHas('watchers', fn ($a) => $a->where('users.id', $userId));
        });
    }

    public function getProgressAttribute(): int
    {
        $checklistItems = $this->checklists->flatMap(fn ($c) => $c->items ?? collect());
        $total = $checklistItems->count();
        if ($total === 0) {
            return $this->completed_at ? 100 : 0;
        }
        $done = $checklistItems->whereNotNull('done_at')->count();
        return (int) round(100 * $done / max(1, $total));
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_at && ! $this->completed_at && $this->due_at->isPast();
    }
}
