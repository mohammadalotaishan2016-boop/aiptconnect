<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\LeaveBalance;
use Modules\HR\Entities\LeaveType;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Modules\HR\Services\LeaveEntitlementService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Modules\HR\Support\HrRole;

class LeaveBalanceController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of leave balances
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = LeaveBalance::with(['employee.department']);

        // Filter by employee
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Filter by year
        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        // Filter by leave type
        if ($request->filled('leave_type')) {
            $query->where('leave_type', $request->leave_type);
        }

        if (!$employee) {
            // For development, show all leave balances
            $leaveBalances = $query->orderBy('year', 'desc')->orderBy('employee_id')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $leaveBalances = $query->orderBy('year', 'desc')->orderBy('employee_id')->paginate(15);
                    break;
                case 'manager':
                    $leaveBalances = $query->whereHas('employee', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->orderBy('year', 'desc')->orderBy('employee_id')->paginate(15);
                    break;
                case 'employee':
                    $leaveBalances = $query->where('employee_id', $employee->id)
                        ->orderBy('year', 'desc')
                        ->paginate(15);
                    break;
                default:
                    $leaveBalances = collect();
            }
        }

        // Restrict employee filter options based on role to avoid exposing other employees.
        if (! $employee || $employee->hasOrganizationScope()) {
            $employees = Employee::where('employment_status', 'active')->orderBy('first_name')->get();
        } elseif ($employee->isDepartmentScoped()) {
            $employees = Employee::where('employment_status', 'active')
                ->where('department_id', $employee->department_id)
                ->orderBy('first_name')
                ->get();
        } else {
            $employees = Employee::where('id', $employee->id)->get();
        }
        $years = LeaveBalance::distinct()->pluck('year')->sort()->reverse();
        $leaveTypes = LeaveType::allByCode()->keys()->all();

        return view('hr::leave-balances.index', compact('leaveBalances', 'employees', 'years', 'leaveTypes'));
    }

    /**
     * Show the form for creating a new leave balance
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if (! HrRole::isHrTeam($employee->hr_role)) {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $leaveTypes = $this->balanceTypeCodes();
        $years = range(date('Y') - 2, date('Y') + 2);

        return view('hr::leave-balances.create', compact('employees', 'leaveTypes', 'years'));
    }

    /**
     * Store a newly created leave balance
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if (! HrRole::isHrTeam($employee->hr_role)) {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'leave_type' => 'required|in:' . implode(',', $this->balanceTypeCodes()),
            'year' => 'required|integer|min:2000|max:2100',
            // Annual leave is accrued by policy; a typed total is an HR override.
            'total_days' => 'nullable|required_unless:leave_type,' . LeaveType::ANNUAL . '|numeric|min:0',
            'used_days' => 'required|numeric|min:0',
            'carried_over_days' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if leave balance already exists for this employee, type, and year
        $existingBalance = LeaveBalance::where('employee_id', $request->employee_id)
            ->where('leave_type', $request->leave_type)
            ->where('year', $request->year)
            ->first();

        if ($existingBalance) {
            return redirect()->back()
                ->with('error', 'Leave balance already exists for this employee, type, and year.')
                ->withInput();
        }

        // Validate that used_days doesn't exceed total_days (annual used days come from approved requests)
        if ($request->leave_type !== LeaveType::ANNUAL && $request->used_days > $request->total_days) {
            return redirect()->back()
                ->with('error', 'Used days cannot exceed total days.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $leaveBalance = LeaveBalance::create(array_merge($request->all(), [
                'total_days' => $request->filled('total_days') ? $request->total_days : 0,
            ]));

            if ($leaveBalance->leave_type === LeaveType::ANNUAL && ! $request->filled('total_days')) {
                app(LeaveEntitlementService::class)->syncAnnualBalance($leaveBalance->employee, (int) $leaveBalance->year);
            } else {
                $this->applyAnnualTotal($leaveBalance, (float) $request->total_days);
            }

            DB::commit();

            return redirect()->route('hr.leave-balances.show', $leaveBalance->id)
                ->with('success', 'Leave balance created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create leave balance: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified leave balance
     */
    public function show($id)
    {
        $leaveBalance = LeaveBalance::with(['employee.department', 'employee.position'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all leave balances
                    break;
                case 'manager':
                    // Managers can see leave balances for their department
                    if ($leaveBalance->employee->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can see only their own leave balances
                    if ($leaveBalance->employee_id !== $employee->id) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        $leaveHistory = $this->getLeaveHistory($leaveBalance->employee_id, $leaveBalance->leave_type, $leaveBalance->year);

        return view('hr::leave-balances.show', compact('leaveBalance', 'leaveHistory'));
    }

    /**
     * Show the form for editing the specified leave balance
     */
    public function edit($id)
    {
        $leaveBalance = LeaveBalance::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if (! HrRole::isHrTeam($employee->hr_role)) {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $leaveTypes = $this->balanceTypeCodes($leaveBalance->leave_type);
        $years = range(date('Y') - 2, date('Y') + 2);

        return view('hr::leave-balances.edit', compact('leaveBalance', 'employees', 'leaveTypes', 'years'));
    }

    /**
     * Update the specified leave balance
     */
    public function update(Request $request, $id)
    {
        $leaveBalance = LeaveBalance::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if (! HrRole::isHrTeam($employee->hr_role)) {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'leave_type' => 'required|in:' . implode(',', $this->balanceTypeCodes($leaveBalance->leave_type)),
            'year' => 'required|integer|min:2000|max:2100',
            'total_days' => 'required|numeric|min:0',
            'used_days' => 'required|numeric|min:0',
            'carried_over_days' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Validate that used_days doesn't exceed total_days (annual used days come from approved requests)
        if ($request->leave_type !== LeaveType::ANNUAL && $request->used_days > $request->total_days) {
            return redirect()->back()
                ->with('error', 'Used days cannot exceed total days.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Annual leave: only a changed total is an HR override; otherwise keep following the policy.
            $totalChanged = round((float) $request->total_days, 2) !== round((float) $leaveBalance->total_days, 2);

            $leaveBalance->update($request->all());
            if ($leaveBalance->leave_type !== LeaveType::ANNUAL || $totalChanged) {
                $this->applyAnnualTotal($leaveBalance, (float) $request->total_days);
            } else {
                app(LeaveEntitlementService::class)->syncAnnualBalance($leaveBalance->employee, (int) $leaveBalance->year);
            }

            DB::commit();

            return redirect()->route('hr.leave-balances.show', $leaveBalance->id)
                ->with('success', 'Leave balance updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update leave balance: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified leave balance
     */
    public function destroy($id)
    {
        $leaveBalance = LeaveBalance::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if (! HrRole::isHrTeam($employee->hr_role)) {
                return view('hr::access-denied');
            }
        }

        try {
            DB::beginTransaction();

            $leaveBalance->delete();

            DB::commit();

            return redirect()->route('hr.leave-balances.index')
                ->with('success', 'Leave balance deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete leave balance: ' . $e->getMessage());
        }
    }

    /**
     * Update leave balance (used days)
     */
    public function updateUsedDays(Request $request, $id)
    {
        $leaveBalance = LeaveBalance::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if (! $employee->canManageEmployees()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'used_days' => 'required|numeric|min:0|max:' . $leaveBalance->total_days
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $leaveBalance->update(['used_days' => $request->used_days]);
            
            return response()->json([
                'success' => true,
                'message' => 'Used days updated successfully',
                'remaining_days' => $leaveBalance->remaining_days,
                'utilization_percentage' => $leaveBalance->utilization_percentage,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update used days'], 500);
        }
    }

    /**
     * Reset leave balances for new year
     */
    public function resetForNewYear(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'year' => 'required|integer|min:' . (date('Y') + 1),
            'carry_over_vacation' => 'boolean',
            'carry_over_sick' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $employees = Employee::where('employment_status', 'active')->get();
            $created = 0;
            $updated = 0;

            $service = app(LeaveEntitlementService::class);

            foreach ($employees as $emp) {
                // Annual balance: new year's accrual plus the unused days of the last two years.
                $existed = LeaveBalance::where('employee_id', $emp->id)
                    ->where('leave_type', LeaveType::ANNUAL)
                    ->where('year', $request->year)
                    ->exists();

                if ($service->syncAnnualBalance($emp, (int) $request->year)) {
                    $existed ? $updated++ : $created++;
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully reset leave balances for {$request->year}. Created: {$created}, Updated: {$updated}",
                'created_count' => $created,
                'updated_count' => $updated,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to reset leave balances: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get leave history for an employee
     */
    private function getLeaveHistory($employeeId, $leaveType, $year)
    {
        return \Modules\HR\Entities\Leave::where('employee_id', $employeeId)
            ->where('leave_type', $leaveType)
            ->whereYear('start_date', $year)
            ->orderBy('start_date', 'desc')
            ->get();
    }

    /**
     * Show leave balance dashboard
     */
    public function dashboard()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        switch ($employee->hr_role) {
            case 'hr_team':
                case 'director':
                return $this->hrTeamDashboard();
            case 'manager':
                return $this->managerDashboard($employee);
            case 'employee':
                return $this->employeeDashboard($employee);
            default:
                return view('hr::access-denied');
        }
    }

    /**
     * HR Team Leave Balance Dashboard
     */
    private function hrTeamDashboard()
    {
        $currentYear = date('Y');
        
        $stats = [
            'total_employees_with_balances' => LeaveBalance::where('year', $currentYear)->distinct('employee_id')->count(),
            'total_vacation_days' => LeaveBalance::where('year', $currentYear)->where('leave_type', 'vacation')->sum('total_days'),
            'total_used_vacation_days' => LeaveBalance::where('year', $currentYear)->where('leave_type', 'vacation')->sum('used_days'),
            'total_sick_days' => LeaveBalance::where('year', $currentYear)->where('leave_type', 'sick_leave')->sum('total_days'),
            'total_used_sick_days' => LeaveBalance::where('year', $currentYear)->where('leave_type', 'sick_leave')->sum('used_days'),
            'balances_by_type' => LeaveBalance::where('year', $currentYear)
                ->selectRaw('leave_type, COUNT(*) as count, SUM(total_days) as total_days, SUM(used_days) as used_days')
                ->groupBy('leave_type')
                ->get(),
        ];

        $lowBalances = LeaveBalance::where('year', $currentYear)
            ->where('leave_type', 'vacation')
            ->with(['employee.department'])
            ->get()
            ->filter(function($balance) {
                return $balance->computed_remaining_days <= 3;
            })
            ->sortBy('computed_remaining_days')
            ->take(10);

        return view('hr::leave-balances.dashboard.hr-team', compact('stats', 'lowBalances'));
    }

    /**
     * Manager Leave Balance Dashboard
     */
    private function managerDashboard($employee)
    {
        $currentYear = date('Y');
        
        $stats = [
            'department_employees_with_balances' => LeaveBalance::where('year', $currentYear)
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->distinct('employee_id')->count(),
            'department_vacation_days' => LeaveBalance::where('year', $currentYear)
                ->where('leave_type', 'vacation')
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->sum('total_days'),
            'department_used_vacation_days' => LeaveBalance::where('year', $currentYear)
                ->where('leave_type', 'vacation')
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->sum('used_days'),
        ];

        $departmentBalances = LeaveBalance::where('year', $currentYear)
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('leave_type')
            ->orderBy('employee_id')
            ->limit(15)
            ->get();

        return view('hr::leave-balances.dashboard.manager', compact('stats', 'departmentBalances'));
    }

    /**
     * Employee Leave Balance Dashboard
     */
    private function employeeDashboard($employee)
    {
        $currentYear = date('Y');
        
        $myBalances = LeaveBalance::where('employee_id', $employee->id)
            ->where('year', $currentYear)
            ->orderBy('leave_type')
            ->get();

        $stats = [
            'total_leave_types' => $myBalances->count(),
            'total_available_days' => $myBalances->sum(function($balance) {
                return (float)$balance->computed_remaining_days;
            }),
            'total_used_days' => $myBalances->sum('used_days'),
        ];

        return view('hr::leave-balances.dashboard.employee', compact('myBalances', 'stats'));
    }

    /**
     * Show leave balance report
     */
    public function report(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $year = $request->get('year', date('Y'));
        $leaveType = $request->get('leave_type');
        $departmentId = $request->get('department_id');

        $query = LeaveBalance::with(['employee.department'])
            ->where('year', $year);

        if ($leaveType) {
            $query->where('leave_type', $leaveType);
        }

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $leaveBalances = $query->get();

        $report = [
            'year' => $year,
            'total_balances' => $leaveBalances->count(),
            'total_days' => $leaveBalances->sum('total_days'),
            'total_used_days' => $leaveBalances->sum('used_days'),
            'total_remaining_days' => $leaveBalances->sum('remaining_days'),
            'by_type' => $leaveBalances->groupBy('leave_type')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_days' => $group->sum('total_days'),
                        'used_days' => $group->sum('used_days'),
                        'remaining_days' => $group->sum('remaining_days'),
                        'utilization_rate' => $group->sum('total_days') > 0 ? round(($group->sum('used_days') / $group->sum('total_days')) * 100, 2) : 0,
                    ];
                }),
            'by_department' => $leaveBalances->groupBy('employee.department.name')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_days' => $group->sum('total_days'),
                        'used_days' => $group->sum('used_days'),
                        'remaining_days' => $group->sum('remaining_days'),
                        'utilization_rate' => $group->sum('total_days') > 0 ? round(($group->sum('used_days') / $group->sum('total_days')) * 100, 2) : 0,
                    ];
                }),
            'utilization_analysis' => $leaveBalances->map(function ($balance) {
                return [
                    'employee' => $balance->employee,
                    'leave_type' => $balance->leave_type,
                    'total_days' => $balance->total_days,
                    'used_days' => $balance->used_days,
                    'remaining_days' => $balance->remaining_days,
                    'utilization_percentage' => $balance->utilization_percentage,
                ];
            })->sortByDesc('utilization_percentage'),
        ];

        $years = LeaveBalance::distinct()->pluck('year')->sort()->reverse();
        $leaveTypes = LeaveType::allByCode()->keys()->all();
        $departments = Department::where('status', 'active')->excludeExcluded()->get();

        return view('hr::leave-balances.report', compact('report', 'year', 'years', 'leaveTypes', 'leaveType', 'departments', 'departmentId'));
    }

    /**
     * Export leave balance data
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $year = $request->get('year', date('Y'));
        $leaveType = $request->get('leave_type');
        $departmentId = $request->get('department_id');

        $query = LeaveBalance::with(['employee.department'])
            ->where('year', $year);

        if ($leaveType) {
            $query->where('leave_type', $leaveType);
        }

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $leaveBalances = $query->get();

        $filename = "leave_balance_report_{$year}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($leaveBalances) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Employee', 'Department', 'Leave Type', 'Year', 'Total Days', 'Used Days',
                'Remaining Days', 'Carried Over Days', 'Utilization %', 'Notes'
            ]);

            // Add data
            foreach ($leaveBalances as $balance) {
                fputcsv($file, [
                    $balance->employee->first_name . ' ' . $balance->employee->last_name,
                    $balance->employee->department ? $balance->employee->department->name : 'N/A',
                    $balance->leave_type,
                    $balance->year,
                    $balance->total_days,
                    $balance->used_days,
                    $balance->remaining_days,
                    $balance->carried_over_days ?? 0,
                    $balance->utilization_percentage . '%',
                    $balance->notes ?? 'N/A',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Bulk add days to all employees' leave balances
     */
    public function bulkAdd(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $validator = Validator::make($request->all(), [
            'leave_type' => 'required|in:' . implode(',', $this->balanceTypeCodes()),
            'year' => 'required|integer|min:2020|max:2100',
            'days' => 'required|numeric|min:0.5|max:365',
            'notes' => 'nullable|string|max:500',
            'all_employees' => 'nullable|boolean',
            'employee_ids' => 'nullable|array',
            'employee_ids.*' => 'integer|exists:hr_employees,id',
            'egypt_holiday' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            $year = $request->year;
            $leaveType = $request->leave_type;
            $daysToAdd = (float) $request->days;
            $notes = $request->notes ?? "Bulk addition of {$daysToAdd} days";
            $egyptHoliday = $request->input('egypt_holiday');
            if ($leaveType === 'vacation' && $egyptHoliday) {
                $notes = "[Egypt annual vacation: {$egyptHoliday}] " . $notes;
            }

            $allEmployees = (bool) $request->input('all_employees', false);
            $employeeIds = $request->input('employee_ids', []);

            $employeesQuery = Employee::where('employment_status', 'active');
            if (!$allEmployees) {
                // Apply only to selected employees (and to none if empty)
                $employeeIds = is_array($employeeIds) ? array_values(array_unique(array_map('intval', $employeeIds))) : [];
                $employeesQuery->whereIn('id', $employeeIds);
            }

            $employees = $employeesQuery->get();
            $updated = 0;
            $created = 0;

            foreach ($employees as $emp) {
                // Annual days are computed from the accrual; extra days are kept as an adjustment on top.
                if ($leaveType === LeaveType::ANNUAL) {
                    $existed = LeaveBalance::where('employee_id', $emp->id)->where('leave_type', $leaveType)->where('year', $year)->exists();
                    app(LeaveEntitlementService::class)->addAnnualAdjustment($emp, (int) $year, $daysToAdd, $notes);
                    $existed ? $updated++ : $created++;
                    continue;
                }

                // Find or create the balance
                $balance = LeaveBalance::firstOrCreate(
                    [
                        'employee_id' => $emp->id,
                        'leave_type' => $leaveType,
                        'year' => $year,
                    ],
                    [
                        'total_days' => 0,
                        'used_days' => 0,
                        'carried_over_days' => 0,
                        'remaining_days' => 0,
                        'reset_date' => Carbon::now(),
                        'notes' => 'Auto-created during bulk add',
                    ]
                );

                // Add days to total_days
                $balance->total_days = (float) $balance->total_days + $daysToAdd;
                $balance->recalculateRemainingDays();
                
                // Update notes
                if ($balance->notes) {
                    $balance->notes = $balance->notes . "\n" . $notes;
                } else {
                    $balance->notes = $notes;
                }

                if ($balance->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }

                $balance->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully added {$daysToAdd} days to {$updated} existing balances and created {$created} new balances for {$leaveType} in {$year}.",
                'updated_count' => $updated,
                'created_count' => $created,
                'total_employees' => $employees->count(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to bulk add days: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Leave types that keep a stored balance: the annual balance (opening carry-over / adjustments)
     * and HR-granted types such as comp-off. $keepCode keeps an existing row's legacy type editable.
     */
    private function balanceTypeCodes(?string $keepCode = null): array
    {
        return LeaveType::allByCode()
            ->filter(fn (LeaveType $type) => in_array($type->balance_mode, ['annual', 'granted'], true) || $type->code === $keepCode)
            ->keys()
            ->all();
    }

    /**
     * For the annual balance, a total typed by HR is stored as an adjustment over the accrual,
     * and used days are recomputed from approved requests.
     */
    private function applyAnnualTotal(LeaveBalance $leaveBalance, float $total): void
    {
        if ($leaveBalance->leave_type !== LeaveType::ANNUAL || !$leaveBalance->employee) {
            return;
        }

        $service = app(LeaveEntitlementService::class);
        $accrued = $service->entitlementForYear($leaveBalance->employee, (int) $leaveBalance->year);
        $custom = $leaveBalance->custom_fields ?? [];
        $custom['adjustment_days'] = round($total - $accrued, 2);
        $leaveBalance->custom_fields = $custom;
        $leaveBalance->save();

        $service->syncAnnualBalance($leaveBalance->employee, (int) $leaveBalance->year);
    }
}
