<?php

namespace Modules\Tasks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Tasks\Entities\TaskTemplate;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Http\Requests\StoreTasksTaskTemplateRequest;
use Modules\Tasks\Http\Requests\UpdateTasksTaskTemplateRequest;

class TaskTemplateController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-task-template-manage', ['only' => ['index', 'store', 'create', 'update', 'destroy', 'edit']]);

        $this->middleware('auth');
        $this->authorizeResource(TaskTemplate::class, 'taskTemplate');
    }

    public function index()
    {
        $items = TaskTemplate::query()
            ->with('workspace:id,name')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('tasks::task-templates.index', compact('items'));
    }

    public function create()
    {
        return view('tasks::task-templates.create', $this->formDependencies());
    }

    public function store(StoreTasksTaskTemplateRequest $request)
    {
        $workspaceId = $request->filled('workspace_id') ? (int) $request->workspace_id : null;
        $slug = $request->filled('slug')
            ? Str::slug($request->string('slug'))
            : $this->resolveSlug($request->string('name'), $workspaceId);

        $data = [
            'workspace_id' => $workspaceId,
            'name'         => $request->string('name'),
            'slug'         => $slug,
            'definition'   => $this->definitionFromRequest($request),
            'sort_order'   => (int) ($request->input('sort_order', 0)),
            'is_active'    => $request->has('is_active'),
        ];

        TaskTemplate::create($data);

        return redirect()
            ->route('tasks.task-templates.index')
            ->with('success', 'Task template created.');
    }

    public function edit(TaskTemplate $taskTemplate)
    {
        return view('tasks::task-templates.edit', array_merge(
            ['taskTemplate' => $taskTemplate],
            $this->formDependencies()
        ));
    }

    public function update(UpdateTasksTaskTemplateRequest $request, TaskTemplate $taskTemplate)
    {
        $workspaceId = $request->filled('workspace_id') ? (int) $request->workspace_id : null;
        $slug = $request->filled('slug')
            ? Str::slug($request->string('slug'))
            : $this->resolveSlug($request->string('name'), $workspaceId, $taskTemplate->id);

        $taskTemplate->update([
            'workspace_id' => $workspaceId,
            'name'         => $request->string('name'),
            'slug'         => $slug,
            'definition'   => $this->definitionFromRequest($request),
            'sort_order'   => (int) ($request->input('sort_order', 0)),
            'is_active'    => $request->has('is_active'),
        ]);

        return redirect()
            ->route('tasks.task-templates.index')
            ->with('success', 'Task template updated.');
    }

    public function destroy(TaskTemplate $taskTemplate)
    {
        $taskTemplate->delete();

        return redirect()
            ->route('tasks.task-templates.index')
            ->with('success', 'Task template removed.');
    }

    /**
     * @return array{workspaces: \Illuminate\Database\Eloquent\Collection<int, Workspace>}
     */
    protected function formDependencies(): array
    {
        $userId = (int) auth()->id();
        $workspaces = Workspace::query()
            ->accessibleBy($userId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return compact('workspaces');
    }

    protected function definitionFromRequest(Request $request): array
    {
        $lines = collect($request->input('checklist_lines', []))
            ->map(fn ($l) => trim((string) $l))
            ->filter()
            ->values()
            ->all();

        $sectionTitle = trim((string) $request->input('checklist_section_title', 'Checklist'));
        if ($sectionTitle === '') {
            $sectionTitle = 'Checklist';
        }

        $checklists = [];
        if ($lines !== []) {
            $checklists[] = [
                'title' => $sectionTitle,
                'items' => array_map(fn (string $label) => ['label' => $label], $lines),
            ];
        }

        return [
            'default_title'          => $request->string('default_title'),
            'default_description'    => $request->input('default_description'),
            'default_priority'       => ($p = $request->input('default_priority')) !== null && (string) $p !== '' ? (string) $p : null,
            'require_assignee'       => $request->has('require_assignee'),
            'due_relative_minutes'   => $request->filled('due_relative_minutes') ? (int) $request->due_relative_minutes : null,
            'estimate_minutes'       => $request->filled('estimate_minutes') ? (int) $request->estimate_minutes : null,
            'checklists'             => $checklists,
        ];
    }

    protected function resolveSlug(string $name, ?int $workspaceId, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'template';
        }
        $slug = $base;
        $i = 2;
        while ($this->slugTaken($slug, $workspaceId, $ignoreId)) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    protected function slugTaken(string $slug, ?int $workspaceId, ?int $ignoreId): bool
    {
        $q = TaskTemplate::query()->where('slug', $slug);
        if ($workspaceId === null) {
            $q->whereNull('workspace_id');
        } else {
            $q->where('workspace_id', $workspaceId);
        }
        if ($ignoreId) {
            $q->where('id', '!=', $ignoreId);
        }

        return $q->exists();
    }
}
