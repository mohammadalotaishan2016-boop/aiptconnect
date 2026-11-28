<?php

namespace Modules\Tasks\Services;

use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\TaskChecklist;
use Modules\Tasks\Entities\TaskChecklistItem;
use Modules\Tasks\Entities\TaskHistory;
use Modules\Tasks\Entities\TaskTemplate;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Entities\WorkspaceMember;
use Modules\Tasks\Events\TaskAssigned;
use Modules\Tasks\Events\TaskCreated;
use Modules\Tasks\Events\TaskStatusChanged;
use Modules\Tasks\Events\TaskUpdated;
use Modules\Tasks\Notifications\TaskAssignedNotification;
use Modules\Tasks\Notifications\TaskStatusChangedNotification;

class TaskService
{
    public function __construct(private HistoryRecorder $history) {}

    /**
     * Create a new task with optional assignees, watchers, departments, tags.
     */
    public function create(Workspace $workspace, array $data, array $opts = []): Task
    {
        return DB::transaction(function () use ($workspace, $data, $opts) {
            $assigneeIdsForLimit = collect($opts['assignees'] ?? [])->filter()->map(fn ($v) => (int) $v)->values();
            if (!empty($data['primary_assignee_id'])) {
                $assigneeIdsForLimit->push((int) $data['primary_assignee_id']);
            }
            $assigneeIdsForLimit->unique()->each(fn ($uid) => $this->assertWipLimit($workspace, $uid));

            $task = new Task();
            $task->workspace_id        = $workspace->id;
            $task->parent_task_id      = $data['parent_task_id'] ?? null;
            $task->reference           = $this->generateReference($workspace);
            $task->title               = $data['title'];
            $task->description         = $data['description'] ?? null;
            $task->status_key          = $data['status_key'] ?? 'backlog';
            $task->priority            = $data['priority'] ?? 'normal';
            $task->primary_assignee_id = $data['primary_assignee_id'] ?? null;
            $task->created_by          = auth()->id();
            $task->story_points        = $data['story_points'] ?? null;
            $task->estimate_minutes    = $data['estimate_minutes'] ?? null;
            $task->start_date          = $data['start_date'] ?? null;
            $task->due_at              = $data['due_at'] ?? null;
            $task->color               = $data['color'] ?? null;
            $task->position            = $this->nextColumnPosition($workspace->id, $task->status_key);
            $task->save();

            $assignees = collect($opts['assignees'] ?? [])->filter()->unique()->values();
            if ($task->primary_assignee_id) {
                $assignees->push($task->primary_assignee_id);
            }
            $assignees = $assignees->unique()->values();
            if ($assignees->isNotEmpty()) {
                $pivot = $assignees->mapWithKeys(fn ($u) => [(int) $u => [
                    'assigned_by' => auth()->id(),
                    'assigned_at' => now(),
                ]])->all();
                $task->assignees()->sync($pivot);
                $this->autoEnrollMembers($workspace, $assignees);
            }

            $watchers = collect($opts['watchers'] ?? [])->filter()->unique()->values();
            if ($watchers->isNotEmpty()) {
                $task->watchers()->sync($watchers->mapWithKeys(fn ($u) => [(int) $u => ['watching_since' => now()]])->all());
                $this->autoEnrollMembers($workspace, $watchers);
            }

            $departments = collect($opts['departments'] ?? [])->filter()->unique()->values();
            if ($departments->isNotEmpty()) {
                foreach ($departments as $deptId) {
                    DB::table('tasks_task_departments')->insertOrIgnore([
                        'task_id' => $task->id,
                        'department_id' => (int) $deptId,
                    ]);
                }
            }

            if (! empty($opts['tag_ids'])) {
                $task->tags()->sync(collect($opts['tag_ids'])->filter()->all());
            }

            $this->history->record($task, 'created', [
                'meta' => ['title' => $task->title, 'reference' => $task->reference],
            ]);

            $templates = collect($opts['task_templates'] ?? []);
            if ($templates->isEmpty() && ! empty($opts['task_template']) && $opts['task_template'] instanceof TaskTemplate) {
                $templates = collect([$opts['task_template']]);
            }
            foreach ($templates as $template) {
                if ($template instanceof TaskTemplate) {
                    $this->applyTemplateChecklists($task, $template, $opts['selected_checklists'] ?? []);
                }
            }

            event(new TaskCreated($task));

            // Notify assignees (database + beams via channel).
            $this->notifyAssignees($task, $assignees->all());

            return $task->fresh(['assignees', 'watchers', 'tags', 'departments']);
        });
    }

    public function update(Task $task, array $data, array $opts = []): Task
    {
        $task->loadMissing('workspace');

        return DB::transaction(function () use ($task, $data, $opts) {
            $original = $task->getOriginal();

            $previousStatus = $task->status_key;
            $previousAssignee = $task->primary_assignee_id;

            // WIP limit checks (only when assignee changes or new assignees are added).
            if (array_key_exists('primary_assignee_id', $data) && !empty($data['primary_assignee_id'])) {
                $newPrimary = (int) $data['primary_assignee_id'];
                if ($newPrimary !== (int) $task->primary_assignee_id) {
                    $this->assertWipLimit($task->workspace, $newPrimary, $task->id);
                }
            }
            if (array_key_exists('assignees', $opts)) {
                $newAssignees = collect($opts['assignees'])->filter()->map(fn ($v) => (int) $v)->unique()->values();
                $existing = $task->assignees()->pluck('users.id')->map(fn ($v) => (int) $v);
                $added = $newAssignees->diff($existing)->values();
                foreach ($added as $uid) {
                    $this->assertWipLimit($task->workspace, (int) $uid, $task->id);
                }
            }

            $task->fill(array_intersect_key($data, array_flip([
                'title', 'description', 'status_key', 'priority',
                'primary_assignee_id', 'story_points', 'estimate_minutes',
                'start_date', 'due_at', 'color', 'parent_task_id', 'archived_at',
            ])));

            // If status moved to a "done"-category column, stamp completed_at.
            if ($task->isDirty('status_key')) {
                $col = DB::table('tasks_status_columns')
                    ->where('workspace_id', $task->workspace_id)
                    ->where('key', $task->status_key)
                    ->first();
                if ($col && $col->category === 'done') {
                    $task->completed_at = $task->completed_at ?? now();
                } else {
                    $task->completed_at = null;
                }
                if ($col && $col->category === 'active' && ! $task->started_at) {
                    $task->started_at = now();
                }
            }

            $task->save();

            // Sync collaborators if provided. Each diff is recorded in task history
            // so reviewers can see who was added/removed and when.
            if (array_key_exists('assignees', $opts)) {
                $assignees = collect($opts['assignees'])->filter()->map(fn ($v) => (int) $v)->unique()->values();
                if ($task->primary_assignee_id) {
                    $assignees->push((int) $task->primary_assignee_id);
                }
                $assignees = $assignees->unique()->values();
                $existing  = $task->assignees()->pluck('users.id')->map(fn ($v) => (int) $v);

                $task->assignees()->sync($assignees->mapWithKeys(fn ($u) => [(int) $u => [
                    'assigned_by' => auth()->id(),
                    'assigned_at' => now(),
                ]])->all());

                $added   = $assignees->diff($existing)->values();
                $removed = $existing->diff($assignees)->values();
                $this->autoEnrollMembers($task->workspace, $added);
                $this->recordCollaboratorDiff($task, 'assignee', $added, $removed);
                $this->notifyAssignees($task, $added->all());
            }

            if (array_key_exists('watchers', $opts)) {
                $watchers = collect($opts['watchers'])->filter()->map(fn ($v) => (int) $v)->unique()->values();
                $existing = $task->watchers()->pluck('users.id')->map(fn ($v) => (int) $v);
                $task->watchers()->sync($watchers->mapWithKeys(fn ($u) => [(int) $u => ['watching_since' => now()]])->all());
                $this->autoEnrollMembers($task->workspace, $watchers);
                $this->recordCollaboratorDiff($task, 'watcher',
                    $watchers->diff($existing)->values(),
                    $existing->diff($watchers)->values());
            }

            if (array_key_exists('departments', $opts)) {
                $departments = collect($opts['departments'])->filter()->map(fn ($v) => (int) $v)->unique()->values();
                $existing = DB::table('tasks_task_departments')->where('task_id', $task->id)->pluck('department_id')->map(fn ($v) => (int) $v);
                DB::table('tasks_task_departments')->where('task_id', $task->id)->delete();
                foreach ($departments as $deptId) {
                    DB::table('tasks_task_departments')->insertOrIgnore([
                        'task_id' => $task->id,
                        'department_id' => $deptId,
                    ]);
                }
                $this->recordCollaboratorDiff($task, 'department',
                    $departments->diff($existing)->values(),
                    $existing->diff($departments)->values());
            }

            if (array_key_exists('tag_ids', $opts)) {
                $tagIds = collect($opts['tag_ids'])->filter()->map(fn ($v) => (int) $v)->unique()->values();
                $existing = $task->tags()->pluck('tasks_tags.id')->map(fn ($v) => (int) $v);
                $task->tags()->sync($tagIds->all());
                $this->recordCollaboratorDiff($task, 'tag',
                    $tagIds->diff($existing)->values(),
                    $existing->diff($tagIds)->values());
            }

            $changes = $this->history->diffTask($task, $original);

            event(new TaskUpdated($task));

            if ($previousStatus !== $task->status_key) {
                event(new TaskStatusChanged($task, $previousStatus, $task->status_key));
                $this->notifyStatusChange($task, $previousStatus);
            }

            if ($previousAssignee !== $task->primary_assignee_id && $task->primary_assignee_id) {
                event(new TaskAssigned($task, (int) $task->primary_assignee_id));
            }

            return $task->refresh();
        });
    }

    protected function assertWipLimit(Workspace $workspace, int $userId, ?int $excludeTaskId = null): void
    {
        if (!$userId) return;
        if (!config('tasks.wip.enabled', true)) return;

        $limit = (int) (($workspace->settings['wip_limit'] ?? null) ?: config('tasks.wip.default_limit', 5));
        if ($limit <= 0) return;

        $q = Task::query()
            ->where('workspace_id', $workspace->id)
            ->whereNull('archived_at')
            ->whereNull('completed_at')
            ->where(function ($qq) use ($userId) {
                $qq->where('primary_assignee_id', $userId)
                   ->orWhereHas('assignees', fn ($a) => $a->where('users.id', $userId));
            });

        if ($excludeTaskId) {
            $q->where('id', '!=', $excludeTaskId);
        }

        $openCount = (int) $q->count();
        if ($openCount >= $limit) {
            throw ValidationException::withMessages([
                'primary_assignee_id' => ["This employee already has {$openCount} open tasks in this workspace (WIP limit: {$limit})."],
            ]);
        }
    }

    /**
     * Link task to multiple workspaces; primary workspace_id is the first selected (or current if still selected).
     * Task departments are synced from flow steps on the selected workspaces.
     */
    public function syncTaskWorkspaces(Task $task, array $workspaceIds, array $data = [], array $opts = []): Task
    {
        $workspaceIds = collect($workspaceIds)->filter()->map(fn ($v) => (int) $v)->unique()->values();
        if ($workspaceIds->isEmpty()) {
            $workspaceIds = collect([(int) $task->workspace_id]);
        }

        return DB::transaction(function () use ($task, $workspaceIds, $data, $opts) {
            foreach ($workspaceIds as $wsId) {
                $ws = Workspace::query()->whereNull('archived_at')->find($wsId);
                if ($ws) {
                    $this->ensureWorkspaceAccess($ws);
                }
            }

            $task->workspaces()->sync($workspaceIds->mapWithKeys(fn ($id) => [(int) $id => [
                'created_at' => now(),
                'updated_at' => now(),
            ]])->all());

            $primaryId = $workspaceIds->contains((int) $task->workspace_id)
                ? (int) $task->workspace_id
                : (int) $workspaceIds->first();

            $this->syncDepartmentsFromWorkspaces($task, $workspaceIds->all());

            if ((int) $task->workspace_id !== $primaryId) {
                $target = Workspace::query()->findOrFail($primaryId);
                return $this->moveToWorkspace($task, $target, $data, $opts);
            }

            if (! empty($data) || ! empty($opts)) {
                return $this->update($task, $data, $opts);
            }

            return $task->fresh(['workspaces', 'departments', 'assignees', 'watchers', 'tags']);
        });
    }

    protected function ensureWorkspaceAccess(Workspace $workspace): void
    {
        if ($workspace->isMember((int) auth()->id())) {
            return;
        }
        WorkspaceMember::firstOrCreate(
            ['workspace_id' => $workspace->id, 'user_id' => (int) auth()->id()],
            ['role' => 'member', 'joined_at' => now()]
        );
    }

    protected function syncDepartmentsFromWorkspaces(Task $task, array $workspaceIds): void
    {
        $deptIds = \Modules\Tasks\Entities\WorkspaceDepartmentFlowStep::query()
            ->whereIn('workspace_id', $workspaceIds)
            ->where('is_active', true)
            ->pluck('department_id')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values();

        DB::table('tasks_task_departments')->where('task_id', $task->id)->delete();
        foreach ($deptIds as $deptId) {
            DB::table('tasks_task_departments')->insertOrIgnore([
                'task_id' => $task->id,
                'department_id' => $deptId,
            ]);
        }
    }

    /**
     * Move task to another workspace (user must be member of target).
     */
    public function moveToWorkspace(Task $task, Workspace $target, array $data, array $opts = []): Task
    {
        $task->loadMissing('workspace');
        $source = $task->workspace;

        if (! $target->isMember((int) auth()->id())) {
            WorkspaceMember::firstOrCreate(
                ['workspace_id' => $target->id, 'user_id' => (int) auth()->id()],
                ['role' => 'member', 'joined_at' => now()]
            );
        }

        if ((int) $source->id === (int) $target->id) {
            return $task;
        }

        return DB::transaction(function () use ($task, $source, $target, $data, $opts) {
            $original = $task->getOriginal();
            $oldWorkspaceId = (int) $task->workspace_id;

            // WIP checks against target workspace for assignees being set in this request.
            $assigneeIdsForLimit = collect($opts['assignees'] ?? [])->filter()->map(fn ($v) => (int) $v);
            if (!empty($data['primary_assignee_id'])) {
                $assigneeIdsForLimit->push((int) $data['primary_assignee_id']);
            }
            $assigneeIdsForLimit->unique()->each(fn ($uid) => $this->assertWipLimit($target, $uid, $task->id));

            $targetStatusKey = $this->resolveStatusKeyForWorkspace($target, $data['status_key'] ?? $task->status_key);
            $targetPosition = $this->nextColumnPosition($target->id, $targetStatusKey);

            // Map department flow step to target workspace if possible.
            $newFlowStepId = null;
            if ($task->department_flow_step_id) {
                $currentStep = \Modules\Tasks\Entities\WorkspaceDepartmentFlowStep::query()
                    ->where('id', $task->department_flow_step_id)
                    ->first();
                if ($currentStep) {
                    $match = \Modules\Tasks\Entities\WorkspaceDepartmentFlowStep::query()
                        ->where('workspace_id', $target->id)
                        ->where('department_id', $currentStep->department_id)
                        ->where('is_active', true)
                        ->orderBy('position')
                        ->first();
                    $newFlowStepId = $match?->id;
                }
            }

            $task->workspace_id = $target->id;
            $task->status_key = $targetStatusKey;
            $task->position = $targetPosition;
            $task->department_flow_step_id = $newFlowStepId;

            if (array_key_exists('parent_task_id', $data) && !empty($data['parent_task_id'])) {
                $parent = Task::query()
                    ->where('workspace_id', $target->id)
                    ->whereKey($data['parent_task_id'])
                    ->first();
                $task->parent_task_id = $parent ? $parent->id : null;
            } elseif ($task->parent_task_id) {
                $parent = Task::query()->find($task->parent_task_id);
                if ($parent && (int) $parent->workspace_id !== (int) $target->id) {
                    $task->parent_task_id = null;
                }
            }

            $task->fill(array_intersect_key($data, array_flip([
                'title', 'description', 'priority',
                'primary_assignee_id', 'story_points', 'estimate_minutes',
                'start_date', 'due_at', 'color', 'archived_at',
            ])));

            $col = DB::table('tasks_status_columns')
                ->where('workspace_id', $target->id)
                ->where('key', $targetStatusKey)
                ->first();
            if ($col && $col->category === 'done') {
                $task->completed_at = $task->completed_at ?? now();
            } elseif ($col && ($col->category ?? '') !== 'done') {
                $task->completed_at = null;
            }
            if ($col && $col->category === 'active' && ! $task->started_at) {
                $task->started_at = now();
            }

            $task->save();

            // Tags: only keep tags that belong to target workspace.
            if (array_key_exists('tag_ids', $opts)) {
                $validTagIds = $target->tags()->pluck('id')->map(fn ($v) => (int) $v)->all();
                $requested = collect($opts['tag_ids'] ?? [])->map(fn ($v) => (int) $v)->intersect($validTagIds)->values();
                $task->tags()->sync($requested->all());
            } else {
                $validTagIds = $target->tags()->pluck('id')->map(fn ($v) => (int) $v)->all();
                $task->tags()->sync(
                    $task->tags()->pluck('tasks_tags.id')->intersect($validTagIds)->values()->all()
                );
            }

            // Sync assignees/watchers/departments with target workspace membership.
            if (array_key_exists('assignees', $opts)) {
                $assignees = collect($opts['assignees'])->filter()->map(fn ($v) => (int) $v)->unique()->values();
                if ($task->primary_assignee_id) {
                    $assignees->push((int) $task->primary_assignee_id);
                }
                $assignees = $assignees->unique()->values();
                $task->assignees()->sync($assignees->mapWithKeys(fn ($u) => [(int) $u => [
                    'assigned_by' => auth()->id(),
                    'assigned_at' => now(),
                ]])->all());
                $this->autoEnrollMembers($target, $assignees);
            }

            if (array_key_exists('watchers', $opts)) {
                $watchers = collect($opts['watchers'])->filter()->map(fn ($v) => (int) $v)->unique()->values();
                $task->watchers()->sync($watchers->mapWithKeys(fn ($u) => [(int) $u => ['watching_since' => now()]])->all());
                $this->autoEnrollMembers($target, $watchers);
            }

            if (array_key_exists('departments', $opts)) {
                $departments = collect($opts['departments'])->filter()->map(fn ($v) => (int) $v)->unique()->values();
                DB::table('tasks_task_departments')->where('task_id', $task->id)->delete();
                foreach ($departments as $deptId) {
                    DB::table('tasks_task_departments')->insertOrIgnore([
                        'task_id' => $task->id,
                        'department_id' => $deptId,
                    ]);
                }
            }

            $this->history->record($task, 'workspace_moved', [
                'meta' => [
                    'from_workspace_id' => $oldWorkspaceId,
                    'to_workspace_id' => $target->id,
                    'from_workspace_name' => $source->name,
                    'to_workspace_name' => $target->name,
                ],
            ]);

            $task->workspaces()->syncWithoutDetaching([
                $target->id => ['created_at' => now(), 'updated_at' => now()],
            ]);

            $this->history->diffTask($task, $original);
            event(new TaskUpdated($task));

            return $task->fresh(['assignees', 'watchers', 'tags', 'departments', 'workspace', 'workspaces']);
        });
    }

    protected function resolveStatusKeyForWorkspace(Workspace $workspace, string $preferredKey): string
    {
        $exists = $workspace->statusColumns()->where('key', $preferredKey)->exists();
        if ($exists) {
            return $preferredKey;
        }
        $first = $workspace->statusColumns()->orderBy('position')->value('key');
        return $first ?: 'backlog';
    }

    public function move(Task $task, string $newStatusKey, ?int $newPosition = null): Task
    {
        return DB::transaction(function () use ($task, $newStatusKey, $newPosition) {
            $oldStatus = $task->status_key;
            $oldPos = $task->position;

            if ($newStatusKey !== $oldStatus) {
                $task->status_key = $newStatusKey;
                $col = DB::table('tasks_status_columns')
                    ->where('workspace_id', $task->workspace_id)
                    ->where('key', $newStatusKey)
                    ->first();
                if ($col && $col->category === 'done') {
                    $task->completed_at = $task->completed_at ?? now();
                } elseif ($col && $col->category !== 'done') {
                    $task->completed_at = null;
                }
                if ($col && $col->category === 'active' && ! $task->started_at) {
                    $task->started_at = now();
                }
            }

            // Re-position within the column.
            if ($newPosition === null) {
                $task->position = $this->nextColumnPosition($task->workspace_id, $newStatusKey);
            } else {
                // Shift others to make room.
                DB::table('tasks_tasks')
                    ->where('workspace_id', $task->workspace_id)
                    ->where('status_key', $newStatusKey)
                    ->where('id', '!=', $task->id)
                    ->where('position', '>=', $newPosition)
                    ->increment('position');
                $task->position = $newPosition;
            }

            $task->save();

            if ($oldStatus !== $newStatusKey) {
                $this->history->record($task, 'status_changed', [
                    'field' => 'status_key',
                    'old_value' => $oldStatus,
                    'new_value' => $newStatusKey,
                ]);
                event(new TaskStatusChanged($task, $oldStatus, $newStatusKey));
                $this->notifyStatusChange($task, $oldStatus);
            } else {
                $this->history->record($task, 'reordered', [
                    'meta' => ['old_position' => $oldPos, 'new_position' => $task->position, 'column' => $newStatusKey],
                ]);
            }

            return $task->refresh();
        });
    }

    public function archive(Task $task): Task
    {
        $task->archived_at = now();
        $task->save();
        $this->history->record($task, 'archived');
        return $task;
    }

    public function unarchive(Task $task): Task
    {
        $task->archived_at = null;
        $task->save();
        $this->history->record($task, 'unarchived');
        return $task;
    }

    /** Generate a unique reference like T-1042. */
    public function generateReference(Workspace $workspace): string
    {
        $prefix = strtoupper((string) config('tasks.reference_prefix', 'T'));
        $next = (int) DB::table('tasks_tasks')->max('id') + 1;
        do {
            $ref = $prefix . '-' . $next;
            $exists = DB::table('tasks_tasks')->where('reference', $ref)->exists();
            $next++;
        } while ($exists);
        return $ref;
    }

    protected function nextColumnPosition(int $workspaceId, string $statusKey): int
    {
        $max = DB::table('tasks_tasks')
            ->where('workspace_id', $workspaceId)
            ->where('status_key', $statusKey)
            ->max('position');
        return (int) $max + 1;
    }

    /**
     * Silently add a set of user IDs as workspace members (role: member) if they
     * are not already members. Called whenever assignees or watchers are synced so
     * that newly-assigned users can actually see and open the workspace.
     */
    protected function autoEnrollMembers(Workspace $workspace, \Illuminate\Support\Collection $userIds): void
    {
        foreach ($userIds->filter()->unique() as $uid) {
            WorkspaceMember::firstOrCreate(
                ['workspace_id' => $workspace->id, 'user_id' => (int) $uid],
                ['role' => 'member', 'joined_at' => now()]
            );
        }
    }

    /**
     * Write one history row per added/removed collaborator (assignee/watcher/department/tag).
     * Keeps the audit trail clean and human-readable.
     */
    protected function recordCollaboratorDiff(Task $task, string $kind, \Illuminate\Support\Collection $added, \Illuminate\Support\Collection $removed): void
    {
        foreach ($added as $id) {
            $this->history->record($task, $kind . '_added', [
                'field'     => $kind,
                'new_value' => (string) $id,
                'meta'      => [$kind . '_id' => (int) $id],
            ]);
        }
        foreach ($removed as $id) {
            $this->history->record($task, $kind . '_removed', [
                'field'     => $kind,
                'old_value' => (string) $id,
                'meta'      => [$kind . '_id' => (int) $id],
            ]);
        }
    }

    protected function notifyAssignees(Task $task, array $userIds): void
    {
        $userIds = array_filter(array_unique(array_map('intval', $userIds)));
        if (empty($userIds)) {
            return;
        }
        $users = \App\Models\User::whereIn('id', $userIds)
            ->where('id', '!=', auth()->id() ?: 0)
            ->get();
        foreach ($users as $user) {
            try {
                $user->notify(new TaskAssignedNotification($task));
            } catch (\Throwable $e) {
                \Log::warning('Tasks: failed to notify assignee', ['user_id' => $user->id, 'task_id' => $task->id, 'err' => $e->getMessage()]);
            }
        }
    }

    /**
     * Apply templates that have not been applied to this task yet (tracked via history).
     *
     * @return int Number of templates newly applied
     */
    public function applyNewTemplatesToTask(Task $task, iterable $templates): int
    {
        $applied = TaskHistory::query()
            ->where('task_id', $task->id)
            ->where('action', 'template_applied')
            ->get()
            ->pluck('meta')
            ->map(fn ($m) => (int) (is_array($m) ? ($m['template_id'] ?? 0) : 0))
            ->filter()
            ->unique()
            ->all();

        $count = 0;
        foreach ($templates as $template) {
            if (! $template instanceof TaskTemplate) {
                continue;
            }
            if (in_array((int) $template->id, $applied, true)) {
                continue;
            }
            $this->applyTemplateChecklists($task, $template);
            $count++;
        }

        return $count;
    }

    /**
     * Create checklists/items from a task template (after the task row exists).
     */
    public function applyTemplateChecklists(Task $task, TaskTemplate $template, ?array $selectedChecklists = null): void
    {
        $selectedChecklists = collect($selectedChecklists ?? []);
        $groups = $template->checklistGroups();
        if ($groups === []) {
            return;
        }

        $checklistPosition = (int) TaskChecklist::where('task_id', $task->id)->max('position');

        foreach ($groups as $groupIndex => $group) {
            $checklistPosition++;
            $checklist = TaskChecklist::create([
                'task_id'  => $task->id,
                'title'    => $group['title'],
                'position' => $checklistPosition,
            ]);
            $itemPos = 0;
            foreach ($group['items'] as $groupItemIndex => $item) {
                $itemPos++;
                $key = $template->id . ':' . $groupIndex . ':' . $groupItemIndex;
                $isChecked = $selectedChecklists->contains($key);
                TaskChecklistItem::create([
                    'checklist_id' => $checklist->id,
                    'label'        => $item['label'],
                    'position'     => $itemPos,
                    'done_at'      => $isChecked ? now() : null,
                    'done_by'      => $isChecked ? auth()->id() : null,
                ]);
            }
        }

        $this->history->record($task, 'template_applied', [
            'new_value' => $template->name,
            'meta'      => [
                'template_id' => $template->id,
                'slug'        => $template->slug,
                'checklists'  => count($groups),
            ],
        ]);
    }

    protected function notifyStatusChange(Task $task, string $previousStatus): void
    {
        $watcherIds = collect()
            ->merge($task->assignees()->pluck('users.id')->all())
            ->merge($task->watchers()->pluck('users.id')->all())
            ->push($task->primary_assignee_id)
            ->push($task->created_by)
            ->filter()
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->reject(fn ($v) => $v === (int) auth()->id())
            ->values();

        if ($watcherIds->isEmpty()) {
            return;
        }

        \App\Models\User::whereIn('id', $watcherIds)->get()->each(function ($u) use ($task, $previousStatus) {
            try {
                $u->notify(new TaskStatusChangedNotification($task, $previousStatus));
            } catch (\Throwable $e) {
                \Log::warning('Tasks: failed status notification', ['user_id' => $u->id, 'err' => $e->getMessage()]);
            }
        });
    }
}
