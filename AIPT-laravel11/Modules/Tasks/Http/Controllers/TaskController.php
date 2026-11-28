<?php

namespace Modules\Tasks\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Modules\Tasks\Entities\CommentAttachment;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\TaskTemplate;
use Modules\Tasks\Entities\TaskAttachment;
use Modules\Tasks\Entities\TaskChecklist;
use Modules\Tasks\Entities\TaskChecklistItem;
use Modules\Tasks\Entities\TaskComment;
use Modules\Tasks\Entities\TaskDependency;
use Modules\Tasks\Entities\TaskDepartmentFlowApproval;
use Modules\Tasks\Entities\TaskHistory;
use Modules\Tasks\Entities\TaskTimeEntry;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Entities\WorkspaceDepartmentFlowStep;
use Modules\Tasks\Notifications\TaskCommentNotification;
use Modules\Tasks\Support\CommentMentions;
use Modules\Tasks\Support\VoiceRecordingRules;
use Modules\Tasks\Services\HistoryRecorder;
use Modules\Tasks\Services\TaskService;
use Modules\Tasks\Services\TasksTimerService;

class TaskController extends Controller
{
    public function __construct(private TaskService $service, private HistoryRecorder $history)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-task-create', ['only' => ['store', 'create']]);
        $this->middleware('permission:tasks-access', ['only' => ['show', 'history']]);
        $this->middleware('permission:tasks-task-edit', ['only' => ['update', 'addChecklist', 'addChecklistItem', 'toggleChecklistItem', 'approveDepartmentStep', 'completeDepartmentFlow', 'addDependency', 'removeDependency']]);
        $this->middleware('permission:tasks-task-delete', ['only' => ['destroy']]);
        $this->middleware('permission:tasks-attachment-upload', ['only' => ['storeAttachment', 'downloadAttachment', 'downloadCommentAttachment']]);
        $this->middleware('permission:tasks-comment-create', ['only' => ['storeComment']]);
        $this->middleware('permission:tasks-time-log', ['only' => ['logTime']]);

        $this->middleware('auth');
    }

    public function create(Workspace $workspace)
    {
        $this->ensureMember($workspace);
        $statuses = $workspace->statusColumns;
        $members = $this->workspaceMembers($workspace);
        $tags = $workspace->tags()->orderBy('name')->get();
        $departments = $this->departmentOptions();
        [$templates, $templateJson] = $this->templatesForWorkspace($workspace);

        return view('tasks::tasks.create', compact('workspace', 'statuses', 'members', 'tags', 'departments', 'templates', 'templateJson'));
    }

    public function store(Request $request, Workspace $workspace)
    {
        $this->ensureMember($workspace);

        $data = $request->validate([
            'title'                => ['required', 'string', 'max:255'],
            'description'          => ['nullable', 'string'],
            'status_key'           => ['nullable', 'string', 'max:64'],
            'priority'             => ['nullable', 'in:low,normal,high,urgent,critical'],
            'primary_assignee_id'  => ['nullable', 'integer', 'exists:users,id'],
            'story_points'         => ['nullable', 'integer', 'min:0', 'max:999'],
            'estimate_minutes'     => ['nullable', 'integer', 'min:0'],
            'start_date'           => ['nullable', 'date'],
            'due_at'               => ['nullable', 'date'],
            'parent_task_id'       => [
                'nullable',
                'integer',
                Rule::exists('tasks_tasks', 'id')->where(fn ($q) => $q->where('workspace_id', $workspace->id)),
            ],
            'assignees'            => ['nullable', 'array'],
            'assignees.*'          => ['integer', 'exists:users,id'],
            'watchers'             => ['nullable', 'array'],
            'watchers.*'           => ['integer', 'exists:users,id'],
            'departments'          => ['nullable', 'array'],
            'departments.*'        => ['integer'],
            'tag_ids'              => ['nullable', 'array'],
            'tag_ids.*'            => ['integer', 'exists:tasks_tags,id'],
            'task_template_ids'    => ['nullable', 'array'],
            'task_template_ids.*'  => [
                'integer',
                Rule::exists('tasks_task_templates', 'id')->where(function ($q) use ($workspace) {
                    $q->where(function ($q2) use ($workspace) {
                        $q2->whereNull('workspace_id')->orWhere('workspace_id', $workspace->id);
                    })->where('is_active', true);
                }),
            ],
        ]);

        $templateIds = collect($data['task_template_ids'] ?? [])->map(fn ($v) => (int) $v)->filter()->unique()->values();
        $templates = $templateIds->isEmpty()
            ? collect()
            : TaskTemplate::query()
                ->forWorkspace($workspace)
                ->active()
                ->whereIn('id', $templateIds->all())
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

        if ($templates->contains(fn (TaskTemplate $t) => $t->requireAssignee()) && empty($data['primary_assignee_id'])) {
            return back()
                ->withInput()
                ->withErrors(['primary_assignee_id' => 'One or more selected templates require a primary assignee.']);
        }

        $this->applyTasksTemplatesDefaultsToTaskData($data, $templates);

        $opts = array_merge(
            $this->collectMultiOpts($request, $data),
            ['selected_checklists' => $request->input('selected_checklists', [])],
            $templates->isNotEmpty() ? ['task_templates' => $templates->all()] : []
        );

        $task = $this->service->create($workspace, $data, $opts);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'task' => $task]);
        }
        return redirect()->route('tasks.show', [$workspace, $task])->with('success', 'Task created: ' . $task->reference);
    }

    public function show(Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $task->load([
            'creator:id,name,email',
            'primaryAssignee:id,name,email',
            'assignees:id,name,email',
            'watchers:id,name,email',
            'tags',
            'departments',
            'checklists.items',
            'attachments',
            'links.creator:id,name',
            'syncLogs' => fn ($q) => $q->orderByDesc('created_at')->limit(20),
            'comments' => fn ($q) => $q->orderByDesc('id')->limit(50),
            'comments.user:id,name,email',
            'comments.attachments',
            'departmentFlowStep',
            'workspaces:id,name,color',
        ]);

        $statuses = $workspace->statusColumns;
        $members = $this->workspaceMembers($workspace);
        $tags = $workspace->tags()->orderBy('name')->get();
        $departments = $this->departmentOptions();

        $flowSteps = $this->departmentFlowStepsForTask($workspace, $task);
        $flowCurrentStep = $task->departmentFlowStep;
        if (! $flowCurrentStep || ! $flowSteps->firstWhere('id', (int) $flowCurrentStep->id)) {
            $flowCurrentStep = null;
        }
        $flowCurrentStepId = $flowCurrentStep?->id ? (int) $flowCurrentStep->id : null;
        $flowCurrentIdx = $flowCurrentStepId ? $flowSteps->search(fn ($s) => (int) $s->id === $flowCurrentStepId) : false;
        $flowNextStep = $flowCurrentIdx !== false ? $flowSteps->get($flowCurrentIdx + 1) : ($flowSteps->first() ?: null);
        $flowIsFinal = $flowCurrentStep && ! $flowNextStep;
        $flowCanApprove = false;
        if ($flowCurrentStep) {
            $flowCanApprove = $flowCurrentStep->approvers()->where('users.id', (int) auth()->id())->exists();
        } elseif ($flowSteps->first()) {
            $flowCanApprove = $flowSteps->first()->approvers()->where('users.id', (int) auth()->id())->exists();
        }

        $history = TaskHistory::where('task_id', $task->id)
            ->with('actor:id,name')
            ->orderByDesc('id')
            ->paginate((int) config('tasks.performance.history_per_page', 30));

        $syncTargets = (array) config('tasks.sync_targets', []);
        $timerService = app(TasksTimerService::class);
        $activeTimer = $timerService->activeEntryForUserOnTask((int) auth()->id(), $task);
        $totalTimeSpentSeconds = (int) TaskTimeEntry::where('task_id', $task->id)->whereNotNull('ended_at')->sum('duration_seconds');
        $timeEntries = TaskTimeEntry::query()
            ->where('task_id', $task->id)
            ->whereNotNull('ended_at')
            ->with('user:id,name')
            ->orderByDesc('ended_at')
            ->limit(15)
            ->get();

        $allWorkspaces = Workspace::query()
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get(['id', 'name', 'color']);

        $workspaceDepartmentMap = $this->buildWorkspaceDepartmentMap();
        $selectedWorkspaceIds = $task->workspaces->pluck('id')
            ->push($workspace->id)
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();
        $selectedDeptIds = $task->departments->pluck('department_id')->map(fn ($v) => (int) $v)->all();

        [$templates, $templateJson] = $this->templatesForWorkspace($workspace);
        $appliedTemplateIds = $this->appliedTemplateIdsForTask($task);

        $flowApprovals = TaskDepartmentFlowApproval::query()
            ->where('task_id', $task->id)
            ->with([
                'approvedBy:id,name',
                'fromStep:id,department_id',
                'toStep:id,department_id',
            ])
            ->orderByDesc('approved_at')
            ->limit(30)
            ->get();

        return view('tasks::tasks.show', compact(
            'workspace',
            'task',
            'statuses',
            'members',
            'tags',
            'departments',
            'allWorkspaces',
            'workspaceDepartmentMap',
            'selectedWorkspaceIds',
            'selectedDeptIds',
            'history',
            'syncTargets',
            'activeTimer',
            'totalTimeSpentSeconds',
            'timeEntries',
            'flowSteps',
            'flowCurrentStep',
            'flowCurrentStepId',
            'flowNextStep',
            'flowIsFinal',
            'flowCanApprove',
            'templates',
            'templateJson',
            'appliedTemplateIds',
            'flowApprovals',
        ));
    }

    public function update(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'title'               => ['nullable', 'string', 'max:255'],
            'description'         => ['nullable', 'string'],
            'status_key'          => ['nullable', 'string', 'max:64'],
            'priority'            => ['nullable', 'in:low,normal,high,urgent,critical'],
            'primary_assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'story_points'        => ['nullable', 'integer', 'min:0'],
            'estimate_minutes'    => ['nullable', 'integer', 'min:0'],
            'start_date'          => ['nullable', 'date'],
            'due_at'              => ['nullable', 'date'],
            'color'               => ['nullable', 'string', 'max:12'],
            'parent_task_id'      => [
                'nullable',
                'integer',
                Rule::exists('tasks_tasks', 'id')->where(fn ($q) => $q->where('workspace_id', $workspace->id)),
            ],
            'assignees'           => ['nullable', 'array'],
            'assignees.*'         => ['integer', 'exists:users,id'],
            'watchers'            => ['nullable', 'array'],
            'watchers.*'          => ['integer', 'exists:users,id'],
            'departments'         => ['nullable', 'array'],
            'departments.*'       => ['integer'],
            'tag_ids'             => ['nullable', 'array'],
            'tag_ids.*'           => ['integer', 'exists:tasks_tags,id'],
            'workspace_ids'       => ['nullable', 'array'],
            'workspace_ids.*'     => ['integer', 'exists:tasks_workspaces,id'],
            'task_template_ids'   => ['nullable', 'array'],
            'task_template_ids.*' => [
                'integer',
                Rule::exists('tasks_task_templates', 'id')->where(function ($q) use ($workspace) {
                    $q->where(function ($q2) use ($workspace) {
                        $q2->whereNull('workspace_id')->orWhere('workspace_id', $workspace->id);
                    })->where('is_active', true);
                }),
            ],
        ]);

        $templateError = $this->validateTemplatesForUpdate($request, $workspace, $task, $data);
        if ($templateError) {
            return back()->withInput()->withErrors(['task_template_ids' => $templateError]);
        }

        $newTemplates = $this->mergeNewTemplateDefaultsForUpdate($request, $workspace, $task, $data);

        $opts = $this->collectMultiOpts($request, $data);
        unset($opts['departments']);
        $presentFromChips = (array) $request->input('_chip_present', []);
        $workspaceIdsSubmitted = $request->has('workspace_ids') || in_array('workspace_ids', $presentFromChips, true);

        if ($workspaceIdsSubmitted) {
            $workspaceIds = collect($request->input('workspace_ids', []))->map(fn ($v) => (int) $v)->filter()->unique()->values()->all();
            if (empty($workspaceIds)) {
                $workspaceIds = [(int) $workspace->id];
            }
            $task = $this->service->syncTaskWorkspaces($task, $workspaceIds, $data, $opts);
            $redirectWorkspace = Workspace::query()->findOrFail((int) $task->workspace_id);
            $message = 'Task updated.';
        } else {
            $task = $this->service->update($task, $data, $opts);
            $redirectWorkspace = $workspace;
            $message = 'Task updated.';
        }

        $appliedCount = $newTemplates->isEmpty()
            ? 0
            : $this->service->applyNewTemplatesToTask($task->fresh(), $newTemplates);
        if ($appliedCount > 0) {
            $message .= ' ' . $appliedCount . ' template(s) applied.';
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'task' => $task]);
        }
        return redirect()->route('tasks.show', [$redirectWorkspace, $task])->with('success', $message);
    }

    public function destroy(Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $this->history->record($task, 'deleted', ['meta' => ['title' => $task->title, 'reference' => $task->reference]]);
        $task->delete();

        return redirect()->route('tasks.list', $workspace)->with('success', 'Task deleted.');
    }

    /** Comments */

    public function storeComment(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'body'                  => ['nullable', 'string', 'max:10000'],
            'mentioned_user_ids'    => ['nullable', 'array'],
            'mentioned_user_ids.*'  => ['integer', 'exists:users,id'],
            'attachments'           => ['nullable', 'array', 'max:10'],
            'attachments.*'         => ['file', 'max:20480'],
            'voice_recordings'   => VoiceRecordingRules::arrayRules(),
            'voice_recordings.*' => VoiceRecordingRules::fileRules(),
        ]);

        if (empty($data['body']) && empty($data['attachments']) && empty($data['voice_recordings'])) {
            return back()->withErrors(['body' => 'Comment cannot be empty.'])->with('open_tab', 'comments');
        }

        $mentionUsers = $this->workspaceMembers($workspace);
        $mentionedIds = CommentMentions::mergeMentionIds(
            $data['mentioned_user_ids'] ?? null,
            $data['body'] ?? null,
            $mentionUsers
        );

        $comment = DB::transaction(function () use ($task, $data, $request, $mentionedIds) {
            $c = TaskComment::create([
                'task_id'             => $task->id,
                'user_id'             => auth()->id(),
                'body'                => $data['body'] ?? null,
                'mentioned_user_ids'  => $mentionedIds !== [] ? $mentionedIds : null,
            ]);

            $disk = config('tasks.storage_disk', 'public');
            $root = trim((string) config('tasks.storage_root', 'tasks'), '/');
            $folder = "{$root}/comments/{$task->id}/{$c->id}";

            foreach ((array) $request->file('attachments', []) as $file) {
                $path = $file->store($folder, $disk);
                CommentAttachment::create([
                    'comment_id'    => $c->id,
                    'disk'          => $disk,
                    'path'          => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type'     => $file->getMimeType(),
                    'size_bytes'    => $file->getSize(),
                    'is_voice'      => false,
                ]);
            }
            foreach ((array) $request->file('voice_recordings', []) as $file) {
                $path = $file->store($folder, $disk);
                CommentAttachment::create([
                    'comment_id'    => $c->id,
                    'disk'          => $disk,
                    'path'          => $path,
                    'original_name' => $file->getClientOriginalName() ?: 'voice.webm',
                    'mime_type'     => $file->getMimeType() ?: 'audio/webm',
                    'size_bytes'    => $file->getSize(),
                    'is_voice'      => true,
                ]);
            }

            $this->history->record($task, 'commented', ['meta' => ['comment_id' => $c->id]]);
            return $c;
        });

        // Notify watchers/assignees of the comment
        $userIds = collect()
            ->merge($task->assignees()->pluck('users.id')->all())
            ->merge($task->watchers()->pluck('users.id')->all())
            ->push($task->primary_assignee_id)
            ->push($task->created_by)
            ->merge($comment->mentioned_user_ids ?? [])
            ->filter()
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->reject(fn ($v) => $v === (int) auth()->id())
            ->values();

        if ($userIds->isNotEmpty()) {
            User::whereIn('id', $userIds)->get()->each(function ($u) use ($task, $comment) {
                try {
                    $u->notify(new TaskCommentNotification($task, $comment));
                } catch (\Throwable $e) {
                    \Log::warning('Tasks: comment notify failed', ['err' => $e->getMessage()]);
                }
            });
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'comment_id' => $comment->id]);
        }
        return redirect()
            ->to(route('tasks.show', [$workspace, $task]) . '#comment-' . $comment->id)
            ->with('success', 'Comment added.')
            ->with('open_tab', 'comments');
    }

    public function downloadCommentAttachment(Workspace $workspace, Task $task, TaskComment $comment, CommentAttachment $attachment)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);
        abort_unless($comment->task_id === $task->id, 404);
        abort_unless($attachment->comment_id === $comment->id, 404);

        $disk = Storage::disk($attachment->disk ?: 'public');
        abort_unless($disk->exists($attachment->path), 404, 'File missing.');

        return $disk->download($attachment->path, $attachment->original_name ?: basename($attachment->path));
    }

    /** Task-level attachments (separate from comments) */

    public function storeAttachment(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'files'   => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['file', 'max:51200'],
        ]);

        $disk = config('tasks.storage_disk', 'public');
        $root = trim((string) config('tasks.storage_root', 'tasks'), '/');

        foreach ($data['files'] as $file) {
            $path = $file->store("{$root}/tasks/{$task->id}", $disk);
            TaskAttachment::create([
                'task_id'       => $task->id,
                'disk'          => $disk,
                'path'          => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getMimeType(),
                'size_bytes'    => $file->getSize(),
                'uploaded_by'   => auth()->id(),
            ]);
            $this->history->record($task, 'attachment_added', ['meta' => ['name' => $file->getClientOriginalName()]]);
        }

        return back()->with('success', 'Attachment(s) uploaded.');
    }

    public function downloadAttachment(Workspace $workspace, Task $task, TaskAttachment $attachment)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);
        abort_unless($attachment->task_id === $task->id, 404);
        $disk = Storage::disk($attachment->disk ?: 'public');
        abort_unless($disk->exists($attachment->path), 404);
        return $disk->download($attachment->path, $attachment->original_name ?: basename($attachment->path));
    }

    /** Time tracking */

    public function logTime(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'note'             => ['nullable', 'string', 'max:255'],
            'started_at'       => ['nullable', 'date'],
        ]);

        $startedAt = $data['started_at'] ?? now()->subMinutes((int) $data['duration_minutes']);
        $startedAt = is_string($startedAt) ? \Carbon\Carbon::parse($startedAt) : $startedAt;

        TaskTimeEntry::create([
            'task_id'          => $task->id,
            'user_id'          => auth()->id(),
            'started_at'       => $startedAt,
            'ended_at'         => $startedAt->copy()->addMinutes((int) $data['duration_minutes']),
            'duration_seconds' => $data['duration_minutes'] * 60,
            'note'             => $data['note'] ?? null,
        ]);

        $task->increment('spent_minutes', $data['duration_minutes']);
        $this->history->record($task, 'time_logged', ['new_value' => (string) $data['duration_minutes']]);

        return back()->with('success', 'Time logged.');
    }

    /** Checklists */

    public function addChecklist(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
        ]);

        $maxPos = (int) TaskChecklist::where('task_id', $task->id)->max('position');
        TaskChecklist::create([
            'task_id'  => $task->id,
            'title'    => $data['title'],
            'position' => $maxPos + 1,
        ]);

        return back()->with('success', 'Checklist added.');
    }

    public function addChecklistItem(Request $request, Workspace $workspace, Task $task, TaskChecklist $checklist)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id && $checklist->task_id === $task->id, 404);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:500'],
        ]);

        $maxPos = (int) TaskChecklistItem::where('checklist_id', $checklist->id)->max('position');
        TaskChecklistItem::create([
            'checklist_id' => $checklist->id,
            'label'        => $data['label'],
            'position'     => $maxPos + 1,
        ]);

        return back()->with('success', 'Item added.');
    }

    public function toggleChecklistItem(Workspace $workspace, Task $task, TaskChecklist $checklist, TaskChecklistItem $item)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id && $checklist->task_id === $task->id && $item->checklist_id === $checklist->id, 404);

        if ($item->done_at) {
            $item->done_at = null;
            $item->done_by = null;
        } else {
            $item->done_at = now();
            $item->done_by = auth()->id();
        }
        $item->save();

        return response()->json(['ok' => true, 'done' => (bool) $item->done_at]);
    }

    /** Dependencies */

    public function addDependency(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'depends_on_task_id' => [
                'required',
                'integer',
                'different:task_id',
                Rule::exists('tasks_tasks', 'id'),
            ],
            'type'               => ['required', 'in:blocks,blocked_by,relates_to,duplicates'],
        ]);

        $dependsOn = Task::query()->select(['id', 'workspace_id'])->findOrFail((int) $data['depends_on_task_id']);
        $dependsOnWorkspace = Workspace::query()->findOrFail((int) $dependsOn->workspace_id);
        $this->ensureMember($dependsOnWorkspace);

        $dep = TaskDependency::firstOrCreate(
            ['task_id' => $task->id, 'depends_on_task_id' => $data['depends_on_task_id'], 'type' => $data['type']],
        );

        $this->history->record($task, 'dependency_added', [
            'meta' => ['depends_on_task_id' => $data['depends_on_task_id'], 'type' => $data['type']],
        ]);

        return back()->with('success', 'Dependency added.');
    }

    public function removeDependency(Workspace $workspace, Task $task, TaskDependency $dependency)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id && $dependency->task_id === $task->id, 404);

        $dependency->delete();
        $this->history->record($task, 'dependency_removed', [
            'meta' => ['depends_on_task_id' => $dependency->depends_on_task_id, 'type' => $dependency->type],
        ]);

        return back()->with('success', 'Dependency removed.');
    }

    /** Department approval flow */
    public function approveDepartmentStep(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'approval_note' => ['nullable', 'string', 'max:255'],
            'note'          => ['nullable', 'string', 'max:255'],
        ]);
        $note = $this->normalizeApprovalNote($data);

        $userId = (int) auth()->id();

        $steps = $this->departmentFlowStepsForTask($workspace, $task);

        if ($steps->isEmpty()) {
            return back()->withErrors(['department_flow' => 'No department flow is configured for this workspace yet.']);
        }

        // Initialize to first step if empty or mismatched (e.g. flow depends on ticket's departments).
        if (! $task->department_flow_step_id || ! $steps->firstWhere('id', (int) $task->department_flow_step_id)) {
            $first = $steps->first();
            $task->department_flow_step_id = $first->id;
            $task->save();
        }

        /** @var WorkspaceDepartmentFlowStep|null $current */
        $current = $steps->firstWhere('id', (int) $task->department_flow_step_id);
        abort_unless($current, 422, 'Invalid current department flow step.');

        $isApprover = $current->approvers()->where('users.id', $userId)->exists();
        abort_unless($isApprover, 403);

        $idx = $steps->search(fn ($s) => (int) $s->id === (int) $current->id);
        $next = $idx !== false ? $steps->get($idx + 1) : null;

        abort_if(! $next, 422, 'This task is already at the final department step.');

        DB::transaction(function () use ($task, $current, $next, $userId, $note) {
            TaskDepartmentFlowApproval::create([
                'task_id'      => $task->id,
                'from_step_id' => $current->id,
                'to_step_id'   => $next->id,
                'approved_by'  => $userId,
                'approved_at'  => now(),
                'note'         => $note,
            ]);

            $task->department_flow_step_id = $next->id;
            $task->save();
        });

        $this->history->record($task, 'department_approved', [
            'meta' => [
                'from_step_id' => (int) $current->id,
                'to_step_id'   => (int) $next->id,
                'note'         => $note,
            ],
        ]);

        return back()->with('success', 'Approved. Task moved to next department step.' . ($note ? ' Note saved.' : ''));
    }

    public function completeDepartmentFlow(Request $request, Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'approval_note' => ['nullable', 'string', 'max:255'],
            'note'          => ['nullable', 'string', 'max:255'],
        ]);
        $note = $this->normalizeApprovalNote($data);

        $userId = (int) auth()->id();

        $steps = $this->departmentFlowStepsForTask($workspace, $task);

        if ($steps->isEmpty()) {
            return back()->withErrors(['department_flow' => 'No department flow is configured for this workspace yet.']);
        }

        abort_unless($task->department_flow_step_id, 422, 'Department flow is not started for this task.');

        /** @var WorkspaceDepartmentFlowStep|null $current */
        $current = $steps->firstWhere('id', (int) $task->department_flow_step_id);
        abort_unless($current, 422, 'Invalid current department flow step.');

        $idx = $steps->search(fn ($s) => (int) $s->id === (int) $current->id);
        $next = $idx !== false ? $steps->get($idx + 1) : null;
        abort_unless(! $next, 422, 'This task is not at the final department step.');

        $isApprover = $current->approvers()->where('users.id', $userId)->exists();
        abort_unless($isApprover, 403);

        DB::transaction(function () use ($task, $current, $userId, $note) {
            TaskDepartmentFlowApproval::create([
                'task_id'      => $task->id,
                'from_step_id' => $current->id,
                'to_step_id'   => null,
                'approved_by'  => $userId,
                'approved_at'  => now(),
                'note'         => $note,
            ]);
        });

        $this->history->record($task, 'department_approved', [
            'meta' => [
                'from_step_id' => (int) $current->id,
                'to_step_id'   => null,
                'note'         => $note,
            ],
        ]);

        return back()->with('success', 'Marked final department as done.' . ($note ? ' Note saved.' : ''));
    }

    /** History (separate page) */

    public function history(Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $history = TaskHistory::where('task_id', $task->id)
            ->with('actor:id,name')
            ->orderByDesc('id')
            ->paginate((int) config('tasks.performance.history_per_page', 30));

        return view('tasks::history.show', compact('workspace', 'task', 'history'));
    }

    /** Helpers */

    /**
     * Merge template defaults into validated task payload when the user left fields blank.
     */
    /**
     * @param  \Illuminate\Support\Collection<int, TaskTemplate>|array<TaskTemplate>  $templates
     */
    protected function applyTasksTemplatesDefaultsToTaskData(array &$data, $templates): void
    {
        $templates = collect($templates)->filter(fn ($t) => $t instanceof TaskTemplate && $t->is_active);

        if ($templates->isEmpty()) {
            return;
        }

        if (empty($data['priority']) || $data['priority'] === 'normal') {
            foreach ($templates as $template) {
                if ($p = $template->defaultPriority()) {
                    $data['priority'] = $p;
                    break;
                }
            }
        }

        if (($data['estimate_minutes'] ?? null) === null || $data['estimate_minutes'] === '') {
            $sum = $templates->sum(fn (TaskTemplate $t) => $t->estimateMinutesDefault() ?? 0);
            if ($sum > 0) {
                $data['estimate_minutes'] = $sum;
            }
        }

        if (empty($data['due_at'])) {
            $earliest = null;
            foreach ($templates as $template) {
                if ($mins = $template->dueRelativeMinutes()) {
                    $candidate = now()->addMinutes((int) $mins);
                    if ($earliest === null || $candidate->lt($earliest)) {
                        $earliest = $candidate;
                    }
                }
            }
            if ($earliest) {
                $data['due_at'] = $earliest->format('Y-m-d H:i:s');
            }
        }
    }

    /**
     * Decide which collaborator/tag fields were actually present in the form.
     * Looks at both the regular `has()` check AND the `_chip_present[]` marker
     * emitted by the chip-picker, so a user deselecting every option correctly
     * clears the relation instead of being silently ignored.
     */
    protected function collectMultiOpts(Request $request, array $validated): array
    {
        $opts = [];
        $presentFromChips = (array) $request->input('_chip_present', []);
        foreach (['assignees', 'watchers', 'departments', 'tag_ids', 'workspace_ids', 'task_template_ids'] as $k) {
            if ($request->has($k) || in_array($k, $presentFromChips, true)) {
                $opts[$k] = $validated[$k] ?? [];
            }
        }
        return $opts;
    }

    /**
     * Returns ALL system users for the assignee/watcher pickers.
     * We intentionally show every user (not just workspace members) so anyone
     * can be assigned a task without a prerequisite "add to workspace" step.
     * When a user is assigned, TaskService auto-enrolls them as a workspace member.
     */
    protected function workspaceMembers(Workspace $workspace): \Illuminate\Support\Collection
    {
        return User::orderBy('name')->get(['id', 'name', 'email']);
    }

    protected function departmentOptions(): \Illuminate\Support\Collection
    {
        if (! \Schema::hasTable('departments')) {
            return collect();
        }
        $nameCol = null;
        foreach (['department_name', 'name', 'title', 'label'] as $c) {
            if (\Schema::hasColumn('departments', $c)) { $nameCol = $c; break; }
        }
        try {
            $q = DB::table('departments');
            if ($nameCol) {
                return $q->select('id', "{$nameCol} as name")->orderBy($nameCol)->get();
            }
            return $q->select('id')->orderBy('id')->get()->map(fn ($r) => (object) ['id' => $r->id, 'name' => 'Department #' . $r->id]);
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /** @param array<string, mixed> $validated */
    protected function normalizeApprovalNote(array $validated): ?string
    {
        $raw = $validated['approval_note'] ?? $validated['note'] ?? null;

        return filled($raw) ? trim((string) $raw) : null;
    }

    /** @return array{0: \Illuminate\Support\Collection, 1: array<int, array<string, mixed>>} */
    protected function templatesForWorkspace(Workspace $workspace): array
    {
        $templates = TaskTemplate::query()
            ->forWorkspace($workspace)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $templateJson = $templates->map(function (TaskTemplate $t) {
            return [
                'id'                   => (int) $t->id,
                'name'                 => $t->name,
                'slug'                 => $t->slug,
                'default_title'        => $t->defaultTitle(),
                'default_description'  => $t->defaultDescription(),
                'default_priority'     => $t->defaultPriority(),
                'require_assignee'     => $t->requireAssignee(),
                'estimate_minutes'     => $t->estimateMinutesDefault(),
                'due_relative_minutes' => $t->dueRelativeMinutes(),
                'checklists'           => $t->checklistGroups(),
            ];
        })->values()->all();

        return [$templates, $templateJson];
    }

    /** @return list<int> */
    protected function appliedTemplateIdsForTask(Task $task): array
    {
        return TaskHistory::query()
            ->where('task_id', $task->id)
            ->where('action', 'template_applied')
            ->get()
            ->pluck('meta')
            ->map(fn ($m) => (int) (is_array($m) ? ($m['template_id'] ?? 0) : 0))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function validateTemplatesForUpdate(Request $request, Workspace $workspace, Task $task, array $data): ?string
    {
        $presentFromChips = (array) $request->input('_chip_present', []);
        if (! $request->has('task_template_ids') && ! in_array('task_template_ids', $presentFromChips, true)) {
            return null;
        }

        $templates = $this->resolveSelectedTemplates($request, $workspace);
        $applied = $this->appliedTemplateIdsForTask($task);
        $newTemplates = $templates->filter(fn (TaskTemplate $t) => ! in_array((int) $t->id, $applied, true));

        if ($newTemplates->contains(fn (TaskTemplate $t) => $t->requireAssignee())
            && empty($data['primary_assignee_id'])
            && empty($task->primary_assignee_id)) {
            return 'One or more selected templates require a primary assignee.';
        }

        return null;
    }

    /** @return \Illuminate\Support\Collection<int, TaskTemplate> */
    protected function mergeNewTemplateDefaultsForUpdate(Request $request, Workspace $workspace, Task $task, array &$data): \Illuminate\Support\Collection
    {
        $presentFromChips = (array) $request->input('_chip_present', []);
        if (! $request->has('task_template_ids') && ! in_array('task_template_ids', $presentFromChips, true)) {
            return collect();
        }

        $templates = $this->resolveSelectedTemplates($request, $workspace);
        $applied = $this->appliedTemplateIdsForTask($task);
        $newTemplates = $templates->filter(fn (TaskTemplate $t) => ! in_array((int) $t->id, $applied, true))->values();

        if ($newTemplates->isNotEmpty()) {
            $this->applyTasksTemplatesDefaultsToTaskData($data, $newTemplates);
        }

        return $newTemplates;
    }

    /** @return \Illuminate\Support\Collection<int, TaskTemplate> */
    protected function resolveSelectedTemplates(Request $request, Workspace $workspace): \Illuminate\Support\Collection
    {
        $ids = collect($request->input('task_template_ids', []))->map(fn ($v) => (int) $v)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return TaskTemplate::query()
            ->forWorkspace($workspace)
            ->active()
            ->whereIn('id', $ids->all())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /** @return array<int, list<int>> workspace_id => department ids from flow steps */
    protected function buildWorkspaceDepartmentMap(): array
    {
        $map = [];
        $steps = WorkspaceDepartmentFlowStep::query()
            ->where('is_active', true)
            ->get(['workspace_id', 'department_id']);

        foreach ($steps as $step) {
            $wsId = (int) $step->workspace_id;
            $deptId = (int) $step->department_id;
            $map[$wsId] ??= [];
            if ($deptId && ! in_array($deptId, $map[$wsId], true)) {
                $map[$wsId][] = $deptId;
            }
        }

        return $map;
    }

    protected function departmentFlowStepsForTask(Workspace $workspace, Task $task): \Illuminate\Support\Collection
    {
        $steps = WorkspaceDepartmentFlowStep::query()
            ->where('workspace_id', $workspace->id)
            ->where('is_active', true)
            ->orderBy('position')
            ->get();

        if ($steps->isEmpty()) {
            return collect();
        }

        $deptIds = $task->relationLoaded('departments')
            ? $task->departments->pluck('department_id')->map(fn ($v) => (int) $v)->unique()->values()
            : $task->departments()->pluck('department_id')->map(fn ($v) => (int) $v)->unique()->values();

        if ($deptIds->isEmpty()) {
            return $steps;
        }

        return $steps->whereIn('department_id', $deptIds->all())->values();
    }
}
