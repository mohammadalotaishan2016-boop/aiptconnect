<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\TaskOps\Entities\EmployeeResponsibility;
use Modules\TaskOps\Entities\EmployeeResponsibilityWeeklyEvaluation;

class EmployeeResponsibilityController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:taskops-responsibility-manage', ['only' => ['index', 'store', 'update', 'destroy', 'weekly', 'weeklyStore', 'history']]);
    }

    private function logActivity(array $payload): void
    {
        DB::table('task_ops_employee_responsibility_activities')->insert(array_merge([
            'actor_user_id' => Auth::id(),
            'created_at' => now(),
        ], $payload));
    }

    private function hasPermission(string $permission): bool
    {
        $u = Auth::user();
        if (! $u) {
            return false;
        }

        return method_exists($u, 'canTransaction') ? $u->canTransaction($permission) : $u->can($permission);
    }

    private function requirePermission(string $permission): void
    {
        abort_unless($this->hasPermission($permission), 403);
    }

    /**
     * TaskOps admin page: manage responsibilities for a given employee (user).
     */
    public function index(User $user)
    {
        $this->requirePermission('taskops-responsibility-manage');

        $responsibilities = EmployeeResponsibility::query()
            ->where('employee_user_id', $user->id)
            ->withCount('weeklyEvaluations')
            ->orderByDesc('is_active')
            ->orderByRaw('COALESCE(weight, 0) DESC')
            ->orderBy('title')
            ->get();

        return view('taskops::responsibilities.index', [
            'employeeUser' => $user,
            'responsibilities' => $responsibilities,
        ]);
    }

    public function store(Request $request, User $user)
    {
        $this->requirePermission('taskops-responsibility-manage');

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'weight' => 'nullable|integer|min:1|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $r = EmployeeResponsibility::create([
            'employee_user_id' => $user->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'weight' => $data['weight'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'created_by_user_id' => Auth::id(),
        ]);

        $this->logActivity([
            'employee_user_id' => $user->id,
            'action' => 'responsibility.created',
            'subject_type' => 'responsibility',
            'subject_id' => $r->id,
            'new_values' => json_encode($r->only(['title', 'description', 'weight', 'is_active'])),
        ]);

        return redirect()
            ->route('taskops.responsibilities.index', $user)
            ->with('success', 'Responsibility added.');
    }

    public function update(Request $request, User $user, EmployeeResponsibility $responsibility)
    {
        $this->requirePermission('taskops-responsibility-manage');

        abort_unless($responsibility->employee_user_id === $user->id, 404);

        $old = $responsibility->only(['title', 'description', 'weight', 'is_active']);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'weight' => 'nullable|integer|min:1|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $responsibility->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'weight' => $data['weight'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        $this->logActivity([
            'employee_user_id' => $user->id,
            'action' => 'responsibility.updated',
            'subject_type' => 'responsibility',
            'subject_id' => $responsibility->id,
            'old_values' => json_encode($old),
            'new_values' => json_encode($responsibility->only(['title', 'description', 'weight', 'is_active'])),
        ]);

        return redirect()
            ->route('taskops.responsibilities.index', $user)
            ->with('success', 'Responsibility updated.');
    }

    public function destroy(User $user, EmployeeResponsibility $responsibility)
    {
        $this->requirePermission('taskops-responsibility-manage');

        abort_unless($responsibility->employee_user_id === $user->id, 404);

        $old = $responsibility->only(['title', 'description', 'weight', 'is_active']);
        $responsibility->delete();

        $this->logActivity([
            'employee_user_id' => $user->id,
            'action' => 'responsibility.deleted',
            'subject_type' => 'responsibility',
            'subject_id' => $responsibility->id,
            'old_values' => json_encode($old),
        ]);

        return redirect()
            ->route('taskops.responsibilities.index', $user)
            ->with('success', 'Responsibility deleted.');
    }

    /**
     * Manager page: weekly evaluation for a direct report.
     * Uses the legacy users.manger_id relation (User::employees()).
     */
    public function weekly(User $user, Request $request)
    {
        $managerId = Auth::id();
        abort_unless($managerId, 403);

        // System admins (or anyone who can manage responsibilities) can evaluate any employee.
        if (! $this->hasPermission('taskops-responsibility-manage')) {
            $this->requirePermission('taskops-responsibility-evaluate');
            abort_unless((int) $user->manger_id === (int) $managerId, 403);
        }

        $weekStart = Carbon::parse($request->get('week_start_date', Carbon::now()))
            ->startOfWeek(Carbon::MONDAY)
            ->toDateString();

        $locked = false;
        if (! $this->hasPermission('taskops-responsibility-manage')) {
            $lockDays = (int) config('taskops.responsibility_eval_edit_days', 14);
            $weekEnd = Carbon::parse($weekStart)->endOfWeek(Carbon::SUNDAY);
            $locked = (int) Carbon::now()->diffInDays($weekEnd, false) < -$lockDays;
        }

        $responsibilities = EmployeeResponsibility::query()
            ->where('employee_user_id', $user->id)
            ->where('is_active', true)
            ->orderByRaw('COALESCE(weight, 0) DESC')
            ->orderBy('title')
            ->get();

        $evaluations = EmployeeResponsibilityWeeklyEvaluation::query()
            ->where('employee_user_id', $user->id)
            ->where('week_start_date', $weekStart)
            ->get()
            ->keyBy('responsibility_id');

        return view('taskops::responsibilities.weekly', [
            'employeeUser' => $user,
            'responsibilities' => $responsibilities,
            'evaluations' => $evaluations,
            'weekStart' => $weekStart,
            'locked' => $locked,
        ]);
    }

    public function weeklyStore(User $user, Request $request)
    {
        $managerId = Auth::id();
        abort_unless($managerId, 403);

        if (! $this->hasPermission('taskops-responsibility-manage')) {
            $this->requirePermission('taskops-responsibility-evaluate');
            abort_unless((int) $user->manger_id === (int) $managerId, 403);
        }

        $data = $request->validate([
            'week_start_date' => 'required|date',
            'items' => 'required|array',
            'items.*.responsibility_id' => 'required|integer',
            'items.*.score' => 'nullable|integer|min:1|max:5',
            'items.*.comment' => 'nullable|string|max:2000',
        ]);

        $weekStart = Carbon::parse($data['week_start_date'])
            ->startOfWeek(Carbon::MONDAY)
            ->toDateString();

        if (! $this->hasPermission('taskops-responsibility-manage')) {
            $lockDays = (int) config('taskops.responsibility_eval_edit_days', 14);
            $weekEnd = Carbon::parse($weekStart)->endOfWeek(Carbon::SUNDAY);
            if ((int) Carbon::now()->diffInDays($weekEnd, false) < -$lockDays) {
                abort(403, 'This week is locked for editing.');
            }
        }

        $respIds = collect($data['items'])->pluck('responsibility_id')->unique()->values();

        $allowedIds = EmployeeResponsibility::query()
            ->where('employee_user_id', $user->id)
            ->where('is_active', true)
            ->whereIn('id', $respIds)
            ->pluck('id')
            ->all();

        DB::transaction(function () use ($data, $user, $weekStart, $allowedIds, $managerId) {
            foreach ($data['items'] as $item) {
                $rid = (int) $item['responsibility_id'];
                if (! in_array($rid, $allowedIds, true)) {
                    continue;
                }

                EmployeeResponsibilityWeeklyEvaluation::updateOrCreate(
                    [
                        'responsibility_id' => $rid,
                        'week_start_date' => $weekStart,
                    ],
                    [
                        'employee_user_id' => $user->id,
                        'reviewer_user_id' => $managerId,
                        'score' => $item['score'] ?? null,
                        'comment' => $item['comment'] ?? null,
                    ]
                );

                $this->logActivity([
                    'employee_user_id' => $user->id,
                    'action' => 'eval.saved',
                    'subject_type' => 'weekly_evaluation',
                    'subject_id' => $rid,
                    'week_start_date' => $weekStart,
                    'new_values' => json_encode([
                        'responsibility_id' => $rid,
                        'score' => $item['score'] ?? null,
                        'comment' => $item['comment'] ?? null,
                        'reviewer_user_id' => $managerId,
                    ]),
                ]);
            }
        });

        return redirect()
            ->route('taskops.responsibilities.weekly', ['user' => $user->id, 'week_start_date' => $weekStart])
            ->with('success', 'Weekly evaluation saved.');
    }

    public function history(User $user, Request $request)
    {
        $me = Auth::user();
        abort_unless($me, 403);

        // Admins can view any; managers can view direct reports if they can evaluate.
        if (! $this->hasPermission('taskops-responsibility-manage')) {
            $this->requirePermission('taskops-responsibility-evaluate');
            abort_unless((int) $user->manger_id === (int) $me->id, 403);
        }

        $from = $request->get('from');
        $to = $request->get('to');

        $responsibilities = EmployeeResponsibility::query()
            ->where('employee_user_id', $user->id)
            ->orderByRaw('COALESCE(weight, 0) DESC')
            ->orderBy('title')
            ->get();

        $evalsQ = EmployeeResponsibilityWeeklyEvaluation::query()
            ->where('employee_user_id', $user->id);

        if ($from) {
            $evalsQ->where('week_start_date', '>=', Carbon::parse($from)->startOfWeek(Carbon::MONDAY)->toDateString());
        }
        if ($to) {
            $evalsQ->where('week_start_date', '<=', Carbon::parse($to)->startOfWeek(Carbon::MONDAY)->toDateString());
        }

        $evals = $evalsQ->orderByDesc('week_start_date')->get();

        $weeks = $evals->pluck('week_start_date')->unique()->values();

        $grid = [];
        foreach ($weeks as $w) {
            $row = ['week_start_date' => $w, 'items' => []];
            foreach ($responsibilities as $r) {
                $ev = $evals->first(fn ($e) => (int) $e->responsibility_id === (int) $r->id && (string) $e->week_start_date->toDateString() === (string) $w);
                $row['items'][$r->id] = $ev;
            }
            $grid[] = $row;
        }

        return view('taskops::responsibilities.history', [
            'employeeUser' => $user,
            'responsibilities' => $responsibilities,
            'weeks' => $weeks,
            'grid' => $grid,
            'from' => $from,
            'to' => $to,
        ]);
    }
}

