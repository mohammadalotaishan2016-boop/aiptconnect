<?php

namespace Modules\Tasks\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Tasks\Entities\WorkspaceDepartmentFlowStep;
use Modules\Tasks\Entities\StatusColumn;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Entities\WorkspaceMember;

class WorkspaceController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-access', ['only' => ['index', 'create', 'show', 'edit']]);
        $this->middleware('permission:tasks-workspace-create', ['only' => ['store']]);
        $this->middleware('permission:tasks-workspace-edit', ['only' => ['update', 'addColumn', 'updateColumn', 'saveDepartmentFlow', 'addMember', 'removeMember', 'saveWipLimit']]);
        $this->middleware('permission:tasks-workspace-delete', ['only' => ['destroy']]);

        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $userId = (int) auth()->id();
        $workspaces = Workspace::accessibleBy($userId)
            ->withCount(['tasks as open_tasks_count' => fn ($q) => $q->whereNull('completed_at')->whereNull('archived_at')])
            ->orderBy('name')
            ->get();

        return view('tasks::workspaces.index', compact('workspaces'));
    }

    public function create()
    {
        return view('tasks::workspaces.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'color'       => ['nullable', 'string', 'max:12'],
            'icon'        => ['nullable', 'string', 'max:64'],
        ]);

        $slug = Str::slug($data['name']) . '-' . Str::lower(Str::random(5));
        $ownerId = (int) auth()->id();
        abort_unless($ownerId > 0, 403);

        $workspace = DB::transaction(function () use ($data, $slug, $ownerId) {
        $workspace = Workspace::create([
            'name'        => $data['name'],
            'slug'        => $slug,
            'description' => $data['description'] ?? null,
            'color'       => $data['color'] ?? '#0d6efd',
            'icon'        => $data['icon'] ?? 'fa-folder',
            'owner_id'    => $ownerId,
            'settings'    => [],
        ]);

        $workspace->refresh();
        abort_if((int) $workspace->id < 1, 500, 'Workspace could not be saved. Check tasks_workspaces.id AUTO_INCREMENT.');

        foreach ((array) config('tasks.default_statuses', []) as $col) {
            $key = (string) ($col['key'] ?? '');
            if ($key === '') {
                continue;
            }
            StatusColumn::firstOrCreate(
                ['workspace_id' => (int) $workspace->id, 'key' => $key],
                [
                    'label'    => (string) ($col['label'] ?? $key),
                    'color'    => (string) ($col['color'] ?? '#6c757d'),
                    'category' => (string) ($col['category'] ?? 'backlog'),
                    'position' => (int) ($col['position'] ?? 0),
                ]
            );
        }

        // Owner is also a member row (simplifies queries)
        WorkspaceMember::firstOrCreate(
            ['workspace_id' => $workspace->id, 'user_id' => $ownerId],
            ['role' => 'owner', 'joined_at' => now()]
        );

        return $workspace;
        });

        return redirect()->route('tasks.workspaces.show', $workspace)
            ->with('success', 'Workspace created.');
    }

    public function show(Workspace $workspace)
    {
        $this->ensureMember($workspace);
        return redirect()->route('tasks.board', $workspace);
    }

    public function edit(Workspace $workspace)
    {
        $this->ensureMember($workspace);
        $members = $workspace->members()->with('user:id,name,email')->orderBy('role')->get();
        $memberIds = $members->pluck('user_id')->map(fn ($v) => (int) $v)->all();
        $invitableUsers = User::query()
            ->whereNotIn('id', $memberIds)
            ->orderBy('name')
            ->limit(1000)
            ->get(['id', 'name', 'email']);
        $columns = $workspace->statusColumns()->orderBy('position')->get();

        $flowSteps = WorkspaceDepartmentFlowStep::query()
            ->where('workspace_id', $workspace->id)
            ->orderBy('position')
            ->with('approvers:id,name,email')
            ->get();

        // Departments list used by the flow configurator (shared table).
        $departments = $this->departmentOptions();

        return view('tasks::workspaces.edit', compact('workspace', 'members', 'invitableUsers', 'columns', 'flowSteps', 'departments'));
    }

    public function update(Request $request, Workspace $workspace)
    {
        $this->ensureMember($workspace);
        $role = $workspace->memberRole((int) auth()->id());
        abort_unless(in_array($role, ['owner', 'admin']), 403);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'color'       => ['nullable', 'string', 'max:12'],
            'icon'        => ['nullable', 'string', 'max:64'],
            'archived_at' => ['nullable', 'date'],
        ]);

        $workspace->update($data);
        return redirect()->route('tasks.workspaces.edit', $workspace)->with('success', 'Workspace updated.');
    }

    public function destroy(Workspace $workspace)
    {
        $this->ensureMember($workspace);
        abort_unless((int) $workspace->owner_id === (int) auth()->id(), 403);
        $workspace->delete();
        return redirect()->route('tasks.workspaces.index')->with('success', 'Workspace deleted.');
    }

    public function addMember(Request $request, Workspace $workspace)
    {
        $this->ensureMember($workspace);
        $role = $workspace->memberRole((int) auth()->id());
        abort_unless(in_array($role, ['owner', 'admin']), 403);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role'    => ['required', 'in:admin,member,viewer'],
        ]);

        WorkspaceMember::firstOrCreate(
            ['workspace_id' => $workspace->id, 'user_id' => $data['user_id']],
            ['role' => $data['role'], 'joined_at' => now()]
        );

        return back()->with('success', 'Member added.');
    }

    public function removeMember(Workspace $workspace, int $userId)
    {
        $this->ensureMember($workspace);
        $role = $workspace->memberRole((int) auth()->id());
        abort_unless(in_array($role, ['owner', 'admin']), 403);
        abort_if($userId === (int) $workspace->owner_id, 422, 'Cannot remove the owner.');

        WorkspaceMember::where('workspace_id', $workspace->id)->where('user_id', $userId)->delete();
        return back()->with('success', 'Member removed.');
    }

    public function updateColumn(Request $request, Workspace $workspace, StatusColumn $column)
    {
        $this->ensureMember($workspace);
        abort_unless($column->workspace_id === $workspace->id, 404);

        $data = $request->validate([
            'label'     => ['nullable', 'string', 'max:96'],
            'color'     => ['nullable', 'string', 'max:12'],
            'category'  => ['nullable', 'in:backlog,active,done'],
            'wip_limit' => ['nullable', 'integer', 'min:0', 'max:99'],
        ]);

        $column->update($data);
        return back()->with('success', 'Column updated.');
    }

    public function addColumn(Request $request, Workspace $workspace)
    {
        abort_if((int) $workspace->id < 1, 404);
        $this->ensureMember($workspace);
        $role = $workspace->memberRole((int) auth()->id());
        abort_unless(in_array($role, ['owner', 'admin']), 403);

        $data = $request->validate([
            'label'    => ['required', 'string', 'max:96'],
            'color'    => ['nullable', 'string', 'max:12'],
            'category' => ['required', 'in:backlog,active,done'],
        ]);

        $maxPos = (int) $workspace->statusColumns()->max('position');
        $key = Str::slug($data['label'], '_');
        $existsKey = StatusColumn::where('workspace_id', $workspace->id)->where('key', $key)->exists();
        if ($existsKey) {
            $key .= '_' . Str::lower(Str::random(4));
        }

        StatusColumn::create([
            'workspace_id' => $workspace->id,
            'key'          => $key,
            'label'        => $data['label'],
            'color'        => $data['color'] ?? '#6c757d',
            'category'     => $data['category'],
            'position'     => $maxPos + 1,
        ]);

        return back()->with('success', 'Column added.');
    }

    public function saveDepartmentFlow(Request $request, Workspace $workspace)
    {
        $this->ensureMember($workspace);
        $role = $workspace->memberRole((int) auth()->id());
        abort_unless(in_array($role, ['owner', 'admin']), 403);

        $data = $request->validate([
            'steps' => ['required', 'array', 'min:1', 'max:50'],
            'steps.*.department_id' => ['required', 'integer'],
            'steps.*.position'      => ['required', 'integer', 'min:0', 'max:1000'],
            'steps.*.is_active'     => ['nullable', 'boolean'],
            'steps.*.approver_ids'  => ['nullable', 'array', 'max:200'],
            'steps.*.approver_ids.*'=> ['integer', 'exists:users,id'],
        ]);

        DB::transaction(function () use ($workspace, $data) {
            $keepIds = [];

            foreach ($data['steps'] as $row) {
                $deptId = (int) $row['department_id'];
                $pos = (int) $row['position'];
                $active = array_key_exists('is_active', $row) ? (bool) $row['is_active'] : true;

                $step = WorkspaceDepartmentFlowStep::firstOrCreate(
                    ['workspace_id' => $workspace->id, 'department_id' => $deptId],
                    ['position' => $pos, 'is_active' => $active],
                );
                $step->position = $pos;
                $step->is_active = $active;
                $step->save();

                $keepIds[] = (int) $step->id;

                $approverIds = array_map('intval', (array) ($row['approver_ids'] ?? []));
                $step->approvers()->sync($approverIds);
            }

            // Remove flow steps that are no longer configured.
            WorkspaceDepartmentFlowStep::query()
                ->where('workspace_id', $workspace->id)
                ->whereNotIn('id', $keepIds)
                ->delete();
        });

        return back()->with('success', 'Department approval flow saved.');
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

    public function saveWipLimit(Request $request, Workspace $workspace)
    {
        $this->ensureMember($workspace);
        $role = $workspace->memberRole((int) auth()->id());
        abort_unless(in_array($role, ['owner', 'admin']), 403);

        $data = $request->validate([
            'wip_limit' => ['nullable', 'integer', 'min:0', 'max:500'],
        ]);

        $settings = (array) ($workspace->settings ?? []);
        $settings['wip_limit'] = isset($data['wip_limit']) ? (int) $data['wip_limit'] : null;
        $workspace->settings = $settings;
        $workspace->save();

        return back()->with('success', 'WIP limit saved.');
    }
}
