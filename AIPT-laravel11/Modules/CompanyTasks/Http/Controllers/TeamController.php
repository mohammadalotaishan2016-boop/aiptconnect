<?php

namespace Modules\CompanyTasks\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\CompanyTasks\Entities\Team;
use Modules\CompanyTasks\Services\AuditLogger;

class TeamController extends Controller
{
    public function index(): Renderable
    {
        $teams = Team::query()->with(['department', 'lead'])->orderByDesc('id')->paginate(20);

        return view('companytasks::teams.index', [
            'teams' => $teams,
        ]);
    }

    public function create(): Renderable
    {
        return view('companytasks::teams.create', [
            'departments' => Department::query()->orderBy('department_name')->get(),
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:255'],
            'lead_user_id' => ['nullable', 'exists:users,id'],
            'member_ids' => ['array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $team = DB::transaction(function () use ($data, $audit) {
            $team = Team::create([
                'department_id' => (int) $data['department_id'],
                'name' => $data['name'],
                'lead_user_id' => $data['lead_user_id'] ? (int) $data['lead_user_id'] : null,
            ]);

            $members = array_values(array_unique(array_map('intval', $data['member_ids'] ?? [])));
            if ($team->lead_user_id) {
                $members[] = (int) $team->lead_user_id;
            }
            $members = array_values(array_unique($members));
            $team->members()->sync($members);

            $audit->system('team_created', Team::class, $team->id, null, $team->toArray());

            return $team;
        });

        return redirect()
            ->route('companytasks.teams.edit', $team)
            ->with('success', 'Team created.');
    }

    public function edit(Team $team): Renderable
    {
        $team->load('members');

        return view('companytasks::teams.edit', [
            'team' => $team,
            'departments' => Department::query()->orderBy('department_name')->get(),
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Team $team, AuditLogger $audit): RedirectResponse
    {
        $old = $team->only(['department_id', 'name', 'lead_user_id']);

        $data = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:255'],
            'lead_user_id' => ['nullable', 'exists:users,id'],
            'member_ids' => ['array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ]);

        DB::transaction(function () use ($data, $team, $audit, $old) {
            $team->update([
                'department_id' => (int) $data['department_id'],
                'name' => $data['name'],
                'lead_user_id' => $data['lead_user_id'] ? (int) $data['lead_user_id'] : null,
            ]);

            $members = array_values(array_unique(array_map('intval', $data['member_ids'] ?? [])));
            if ($team->lead_user_id) {
                $members[] = (int) $team->lead_user_id;
            }
            $members = array_values(array_unique($members));
            $team->members()->sync($members);

            $audit->system('team_updated', Team::class, $team->id, $old, $team->only(array_keys($old)));
        });

        return redirect()
            ->route('companytasks.teams.edit', $team)
            ->with('success', 'Team updated.');
    }
}

