<?php
// app/Http/Controllers/ActionsTypeTransactionController.php

namespace App\Http\Controllers;

use App\Models\AccTransaction;
use App\Models\ActionsTypeTransaction;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class ActionsTypeTransactionController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:action-type-list', ['only' => ['show']]);

        $this->middleware('auth');
        $this->middleware('permission:action-type-list|action-type-create|action-type-edit|action-type-delete', ['only' => ['index', 'userAssignments']]);
        $this->middleware('permission:action-type-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:action-type-edit', ['only' => ['edit', 'update', 'syncUserAssignments', 'addWorkflowRole']]);
        $this->middleware('permission:action-type-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        $departments = Department::orderBy('department_name')->get();
        $departmentId = $request->input('department_id');

        $query = ActionsTypeTransaction::with('department')
            ->withCount('users')
            ->orderBy('department_id')
            ->orderBy('name');

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $items = $query->paginate(50)->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name', 'username', 'department_id']);
        $roles = Role::orderBy('name')->get(['id', 'name']);
        $assignableTypes = ActionsTypeTransaction::with('department')
            ->orderBy('department_id')
            ->orderBy('name')
            ->get();
        $typesByDepartment = $assignableTypes
            ->groupBy('department_id')
            ->map(function ($types) {
                return $types->map(fn ($t) => [
                    'id' => (int) $t->id,
                    'name' => $t->name,
                ])->values();
            });

        return view('actions_type_transactions.index', compact(
            'items',
            'departments',
            'departmentId',
            'users',
            'roles',
            'assignableTypes',
            'typesByDepartment'
        ));
    }

    public function create()
    { 
        $departments = Department::all();
        $roles = Role::all();
        return view('actions_type_transactions.create', compact('departments', 'roles'));
    }

 
public function store(Request $request)
{
    $request->validate([
        'name' => 'required|unique:actions_type_transactions,name',
        'department_id' => 'required|exists:departments,id',
        'role_ranks_data' => 'required|array|min:1',
        'draft'=>'required',
    ]);

    $roleRanks = AccTransaction::parseRoleRanksFormData($request->role_ranks_data);
    if (empty($roleRanks)) {
        return back()->withInput()->with('error', 'Please add at least one role to the workflow.');
    }

    ActionsTypeTransaction::create([
        'name' => $request->name,
        'department_id' => $request->department_id,
        'role_ranks' => $roleRanks,
        'has_bills'=>$request->Bills,
        'draft'=>$request->draft,
    ]);

    return redirect()->route('actions-type-transactions.index')->with('success', 'Created successfully');
}

    public function edit(ActionsTypeTransaction $actionsTypeTransaction)
    {
        $departments = Department::all();
        $roles = Role::all();
        return view('actions_type_transactions.edit', compact('actionsTypeTransaction', 'departments', 'roles'));
    }




   public function update(Request $request, ActionsTypeTransaction $actionsTypeTransaction)
{
    $request->validate([
        'name' => 'required|unique:actions_type_transactions,name,' . $actionsTypeTransaction->id,
        'department_id' => 'required|exists:departments,id',
        'role_ranks_data' => 'required|array|min:1',
                'draft'=>'required',

    ]);

    $previousRanks = AccTransaction::normalizeRoleRanksFromDb($actionsTypeTransaction->role_ranks);
    $roleRanks = AccTransaction::parseRoleRanksFormData($request->role_ranks_data);
    if (empty($roleRanks)) {
        return back()->withInput()->with('error', 'Please add at least one role to the workflow.');
    }

    $actionsTypeTransaction->update([
        'name' => $request->name,
        'department_id' => $request->department_id,
        'role_ranks' => $roleRanks,
        'has_bills'=>$request->Bills,
        'draft'=>$request->draft,
    ]);

    $this->syncTransactionsWorkflow($actionsTypeTransaction->id, $previousRanks, $roleRanks);

    return redirect()->route('actions-type-transactions.index')->with('success', 'Updated successfully.');
}

    /**
     * Copy the action-type workflow onto existing transactions without wiping approvals.
     * New roles start at status F; existing (role_id, rank) pairs keep T/F.
     */
    protected function syncTransactionsWorkflow(int $typeId, array $previousRanks, array $roleRanks): void
    {
        $previousSignature = $this->workflowSignature($previousRanks);
        $newSignature = $this->workflowSignature($roleRanks);
        if ($previousSignature === $newSignature) {
            return;
        }

        $newRoleIdCounts = array_count_values(array_map(fn ($e) => (int) $e['role_id'], $roleRanks));

        $transactions = AccTransaction::where('type_transactions_id', $typeId)->get();
        foreach ($transactions as $transaction) {
            $statusByPair = [];
            $statusByRole = [];
            foreach ($transaction->role_ranks as $entry) {
                if (!isset($entry['role_id'])) {
                    continue;
                }
                $roleId = (int) $entry['role_id'];
                $rank = (int) ($entry['rank'] ?? 0);
                $status = ($entry['status'] ?? 'F') === 'T' ? 'T' : 'F';
                $statusByPair[$roleId . ':' . $rank] = $status;
                $statusByRole[$roleId] = $status;
            }

            $newRoleRanks = [];
            foreach ($roleRanks as $entry) {
                $roleId = (int) $entry['role_id'];
                $rank = (int) ($entry['rank'] ?? 1);
                $status = $statusByPair[$roleId . ':' . $rank] ?? null;
                if ($status === null && ($newRoleIdCounts[$roleId] ?? 0) === 1) {
                    $status = $statusByRole[$roleId] ?? 'F';
                }
                $newRoleRanks[] = [
                    'role_id' => $roleId,
                    'rank'    => $rank,
                    'status'  => $status ?? 'F',
                ];
            }

            $transaction->role_ranks = $newRoleRanks;
            $transaction->saveQuietly();
        }
    }

    protected function workflowSignature(array $roleRanks): string
    {
        $pairs = [];
        foreach ($roleRanks as $entry) {
            if (!isset($entry['role_id'])) {
                continue;
            }
            $pairs[] = ((int) $entry['role_id']) . ':' . ((int) ($entry['rank'] ?? 1));
        }
        return implode('|', $pairs);
    }


    public function destroy(ActionsTypeTransaction $actionsTypeTransaction)
    {
        $actionsTypeTransaction->delete();
        return back()->with('success', 'Deleted');
    }

    public function userAssignments(Request $request, User $user)
    {
        $departmentId = $request->filled('department_id') ? (int) $request->department_id : null;

        $query = $user->assignedActionTypes();
        if ($departmentId) {
            $query->where('actions_type_transactions.department_id', $departmentId);
        }

        return response()->json([
            'user_id' => $user->id,
            'user_department_id' => $user->department_id ? (int) $user->department_id : null,
            'ids' => $query->pluck('actions_type_transactions.id')->map(fn ($id) => (int) $id)->values(),
        ]);
    }

    public function syncUserAssignments(Request $request, User $user)
    {
        $request->validate([
            'department_id' => 'required|exists:departments,id',
            'type_ids' => 'nullable|array',
            'type_ids.*' => 'integer|exists:actions_type_transactions,id',
        ]);

        $departmentId = (int) $request->department_id;
        $incomingIds = collect($request->input('type_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $departmentTypeIds = ActionsTypeTransaction::where('department_id', $departmentId)
            ->whereIn('id', $incomingIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        $otherDepartmentIds = $user->assignedActionTypes()
            ->where('actions_type_transactions.department_id', '!=', $departmentId)
            ->pluck('actions_type_transactions.id')
            ->map(fn ($id) => (int) $id);

        $user->assignedActionTypes()->sync(
            $otherDepartmentIds->merge($departmentTypeIds)->unique()->values()->all()
        );

        $deptName = Department::where('id', $departmentId)->value('department_name') ?? 'this department';
        $count = $departmentTypeIds->count();
        $message = $count === 0
            ? $user->name . ' has no ' . $deptName . ' types assigned (other departments are unchanged).'
            : $user->name . ' can create ' . $count . ' ' . $deptName . ' transaction type(s).';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'count' => $count]);
        }

        return redirect()->route('actions-type-transactions.index')->with('success', $message);
    }

    /**
     * Append a role at a step onto selected action types (existing role_ranks JSON).
     * Does not replace the workflow. Existing acc_transactions keep their T/F.
     */
    public function addWorkflowRole(Request $request)
    {
        $request->validate([
            'department_id' => 'required|exists:departments,id',
            'type_ids' => 'required|array|min:1',
            'type_ids.*' => 'integer|exists:actions_type_transactions,id',
            'role_id' => 'required|integer|exists:roles,id',
            'rank' => 'required|integer|min:1|max:15',
        ]);

        $departmentId = (int) $request->department_id;
        $roleId = (int) $request->role_id;
        $rank = (int) $request->rank;

        $types = ActionsTypeTransaction::where('department_id', $departmentId)
            ->whereIn('id', $request->input('type_ids', []))
            ->get();

        if ($types->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Select at least one transaction type from this department.',
            ], 422);
        }

        $updated = [];
        $alreadyCount = 0;

        foreach ($types as $type) {
            $previous = AccTransaction::normalizeRoleRanksFromDb($type->role_ranks);
            $clean = [];
            foreach ($previous as $entry) {
                if (!isset($entry['role_id'])) {
                    continue;
                }
                $clean[] = [
                    'role_id' => (int) $entry['role_id'],
                    'rank' => (int) ($entry['rank'] ?? 1),
                ];
            }

            $exists = false;
            foreach ($clean as $entry) {
                if ($entry['role_id'] === $roleId && $entry['rank'] === $rank) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $alreadyCount++;
                $updated[] = [
                    'id' => (int) $type->id,
                    'role_ranks_formatted' => $type->role_ranks_formatted,
                ];
                continue;
            }

            $newRanks = $clean;
            $newRanks[] = [
                'role_id' => $roleId,
                'rank' => $rank,
            ];

            $type->role_ranks = $newRanks;
            $type->save();
            $this->syncTransactionsWorkflow($type->id, $clean, $newRanks);
            $type->refresh();

            $updated[] = [
                'id' => (int) $type->id,
                'role_ranks_formatted' => $type->role_ranks_formatted,
            ];
        }

        $addedCount = $types->count() - $alreadyCount;
        $roleName = Role::where('id', $roleId)->value('name') ?? ('Role #' . $roleId);

        if ($addedCount === 0) {
            $message = $roleName . ' is already on Step ' . $rank . ' for the selected type(s).';
        } elseif ($alreadyCount > 0) {
            $message = 'Added ' . $roleName . ' to Step ' . $rank . ' on ' . $addedCount . ' type(s). Already present on ' . $alreadyCount . '.';
        } else {
            $message = 'Added ' . $roleName . ' to Step ' . $rank . ' on ' . $addedCount . ' type(s). Roles with Ranks is updated.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'updated' => $updated,
        ]);
    }
}
