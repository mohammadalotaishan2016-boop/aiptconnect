<?php

namespace Modules\Tasks\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\TaskLink;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Notifications\TaskSyncSpawnedNotification;
use Modules\Tasks\Services\Syncers\SpawnException;
use Modules\Tasks\Services\TaskSyncService;

class SyncController extends Controller
{
    public function __construct(private TaskSyncService $sync)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-task-edit', ['only' => ['fields', 'unlink']]);
        $this->middleware('permission:tasks-sync-link', ['only' => ['link']]);
        $this->middleware('permission:tasks-sync-spawn', ['only' => ['spawn']]);

        $this->middleware('auth');
    }

    public function fields(string $module)
    {
        $syncer = $this->sync->syncer($module);
        abort_unless($syncer, 404, 'Unknown sync target.');
        return response()->json([
            'alias'  => $syncer->alias(),
            'label'  => $syncer->label(),
            'fields' => $syncer->fields(),
        ]);
    }

    public function spawn(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'target_module' => ['required', 'string'],
            'payload'       => ['nullable', 'array'],
        ]);

        $module = $data['target_module'];
        abort_unless($this->sync->syncer($module), 404, 'Unknown sync target.');

        try {
            $link = $this->sync->spawn($task, $module, $data['payload'] ?? []);
        } catch (SpawnException $e) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }
            return back()->withErrors(['sync' => $e->getMessage()]);
        }

        // Notify watchers + assignees
        $userIds = collect()
            ->merge($task->assignees()->pluck('users.id')->all())
            ->merge($task->watchers()->pluck('users.id')->all())
            ->push($task->primary_assignee_id)
            ->push($task->created_by)
            ->filter()->map(fn ($v) => (int) $v)->unique()
            ->reject(fn ($v) => $v === (int) auth()->id());

        if ($userIds->isNotEmpty()) {
            User::whereIn('id', $userIds)->get()->each(function ($u) use ($task, $link) {
                try { $u->notify(new TaskSyncSpawnedNotification($task, $link)); } catch (\Throwable $e) {}
            });
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'link' => $link]);
        }
        return back()->with('success', "Spawned record in {$module}.");
    }

    public function link(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'target_module' => ['required', 'string'],
            'target_type'   => ['required', 'string'],
            'target_id'     => ['required', 'integer', 'min:1'],
            'target_label'  => ['nullable', 'string', 'max:255'],
        ]);

        abort_unless($this->sync->syncer($data['target_module']), 404, 'Unknown sync target.');
        $this->sync->link($task, $data['target_module'], $data['target_type'], (int) $data['target_id'], $data['target_label'] ?? null);

        return back()->with('success', 'Link created.');
    }

    public function unlink(Workspace $workspace, Task $task, TaskLink $link)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id && $link->task_id === $task->id, 404);

        $this->sync->unlink($link);
        return back()->with('success', 'Link removed.');
    }
}
