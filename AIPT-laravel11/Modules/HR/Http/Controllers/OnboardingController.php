<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Onboarding;
use Modules\HR\Entities\Employee;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class OnboardingController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of onboarding processes
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Onboarding::with(['employee', 'employee.department', 'onboardingManager']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by employee
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        // Filter by onboarding type
        if ($request->filled('onboarding_type')) {
            $query->where('onboarding_type', $request->onboarding_type);
        }

        if (!$employee) {
            // For development, show all onboarding processes
            $onboardings = $query->orderBy('start_date', 'desc')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $onboardings = $query->orderBy('start_date', 'desc')->paginate(15);
                    break;
                case 'manager':
                    $onboardings = $query->whereHas('employee', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->orderBy('start_date', 'desc')->paginate(15);
                    break;
                case 'employee':
                    $onboardings = $query->where('employee_id', $employee->id)
                        ->orderBy('start_date', 'desc')
                        ->paginate(15);
                    break;
                default:
                    $onboardings = collect();
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $onboardingTypes = ['new_hire', 'transfer', 'promotion', 'rehire'];

        return view('hr::onboardings.index', compact('onboardings', 'employees', 'departments', 'onboardingTypes'));
    }

    /**
     * Show the form for creating a new onboarding process
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $hrTeam = Employee::where('hr_role', 'hr_team')
            ->where('employment_status', 'active')
            ->get();
        $onboardingTypes = ['new_hire', 'transfer', 'promotion', 'rehire'];
        $statuses = ['not_started', 'in_progress', 'completed', 'on_hold', 'cancelled'];

        return view('hr::onboardings.create', compact('employees', 'hrTeam', 'onboardingTypes', 'statuses'));
    }

    /**
     * Store a newly created onboarding process
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'onboarding_manager_id' => 'required|exists:hr_employees,id',
            'start_date' => 'required|date',
            'target_completion_date' => 'required|date|after:start_date',
            'completion_date' => 'nullable|date|after:start_date',
            'status' => 'required|in:planned,in_progress,completed,cancelled',
            'buddy_id' => 'nullable|exists:hr_employees,id',
            'welcome_message' => 'nullable|string',
            'notes' => 'nullable|string',
            'feedback' => 'nullable|string',
            'satisfaction_score' => 'nullable|numeric|min:0|max:5',
            'is_remote_onboarding' => 'boolean',
            'equipment_provided' => 'nullable|string',
            'access_granted' => 'nullable|string',
            'checklist_items' => 'nullable|array',
            'completed_items' => 'nullable|array',
            'custom_fields' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if employee already has an active onboarding process
        $existingOnboarding = Onboarding::where('employee_id', $request->employee_id)
            ->whereIn('status', ['not_started', 'in_progress', 'on_hold'])
            ->first();

        if ($existingOnboarding) {
            return redirect()->back()
                ->with('error', 'This employee already has an active onboarding process.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $onboarding = Onboarding::create($request->except('checklist_items'));

            // Store checklist items as JSON if provided
            if ($request->has('checklist_items')) {
                $onboarding->update(['checklist_items' => $request->checklist_items]);
            }

            DB::commit();

            return redirect()->route('hr.onboardings.show', $onboarding->id)
                ->with('success', 'Onboarding process created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create onboarding process: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified onboarding process
     */
    public function show($id)
    {
        $onboarding = Onboarding::with([
            'employee', 'employee.department', 'employee.position', 
            'onboardingManager', 'buddy'
        ])->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all onboarding processes
                    break;
                case 'manager':
                    // Managers can only see onboarding processes of employees in their department
                    if ($onboarding->employee->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can only see their own onboarding processes
                    if ($onboarding->employee_id !== $employee->id) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        $progress = $this->calculateProgress($onboarding);
        $overdueTasks = collect();
        
        // Check for overdue tasks in checklist_items JSON field
        if ($onboarding->checklist_items) {
            $overdueTasks = collect($onboarding->checklist_items)->filter(function ($item) {
                return isset($item['due_date']) && 
                       Carbon::parse($item['due_date'])->isPast() && 
                       ($item['status'] ?? 'pending') !== 'completed';
            });
        }

        return view('hr::onboardings.show', compact('onboarding', 'progress', 'overdueTasks'));
    }

    /**
     * Show the form for editing the specified onboarding process
     */
    public function edit($id)
    {
        $onboarding = Onboarding::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $hrTeam = Employee::where('hr_role', 'hr_team')
            ->where('employment_status', 'active')
            ->get();
        $onboardingTypes = ['new_hire', 'transfer', 'promotion', 'rehire'];
        $statuses = ['not_started', 'in_progress', 'completed', 'on_hold', 'cancelled'];

        return view('hr::onboardings.edit', compact('onboarding', 'employees', 'hrTeam', 'onboardingTypes', 'statuses'));
    }

    /**
     * Update the specified onboarding process
     */
    public function update(Request $request, $id)
    {
        $onboarding = Onboarding::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'onboarding_manager_id' => 'required|exists:hr_employees,id',
            'start_date' => 'required|date',
            'target_completion_date' => 'required|date|after:start_date',
            'completion_date' => 'nullable|date|after:start_date',
            'status' => 'required|in:planned,in_progress,completed,cancelled',
            'buddy_id' => 'nullable|exists:hr_employees,id',
            'welcome_message' => 'nullable|string',
            'notes' => 'nullable|string',
            'feedback' => 'nullable|string',
            'satisfaction_score' => 'nullable|numeric|min:0|max:5',
            'is_remote_onboarding' => 'boolean',
            'equipment_provided' => 'nullable|string',
            'access_granted' => 'nullable|string',
            'checklist_items' => 'nullable|array',
            'completed_items' => 'nullable|array',
            'custom_fields' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if employee already has an active onboarding process (excluding current)
        if ($request->employee_id !== $onboarding->employee_id) {
            $existingOnboarding = Onboarding::where('employee_id', $request->employee_id)
                ->whereIn('status', ['not_started', 'in_progress', 'on_hold'])
                ->where('id', '!=', $id)
                ->first();

            if ($existingOnboarding) {
                return redirect()->back()
                    ->with('error', 'This employee already has an active onboarding process.')
                    ->withInput();
            }
        }

        try {
            DB::beginTransaction();

            $onboarding->update($request->all());

            DB::commit();

            return redirect()->route('hr.onboardings.show', $onboarding->id)
                ->with('success', 'Onboarding process updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update onboarding process: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified onboarding process
     */
    public function destroy($id)
    {
        $onboarding = Onboarding::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        // Check if onboarding is in progress
        if ($onboarding->status === 'in_progress') {
            return redirect()->back()
                ->with('error', 'Cannot delete onboarding process that is in progress.');
        }

        try {
            DB::beginTransaction();

            $onboarding->delete();

            DB::commit();

            return redirect()->route('hr.onboardings.index')
                ->with('success', 'Onboarding process deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete onboarding process: ' . $e->getMessage());
        }
    }

    /**
     * Update onboarding status
     */
    public function updateStatus(Request $request, $id)
    {
        $onboarding = Onboarding::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:not_started,in_progress,completed,on_hold,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $data = ['status' => $request->status];
            
            // Set actual completion date if status is completed
            if ($request->status === 'completed') {
                $data['actual_completion_date'] = Carbon::now();
            }

            $onboarding->update($data);
            
            return response()->json([
                'success' => true,
                'message' => 'Onboarding status updated successfully',
                'status' => $onboarding->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update status'], 500);
        }
    }

    /**
     * Update checklist item status
     */
    public function updateChecklistItem(Request $request, $id)
    {
        $onboarding = Onboarding::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'checklist_item_index' => 'required|integer|min:0',
            'status' => 'required|in:not_started,in_progress,completed,on_hold',
            'completion_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $checklistItems = $onboarding->checklist_items ?? [];
            $itemIndex = $request->checklist_item_index;
            
            if (!isset($checklistItems[$itemIndex])) {
                return response()->json(['error' => 'Checklist item not found'], 404);
            }
            
            $checklistItems[$itemIndex]['status'] = $request->status;
            
            if ($request->status === 'completed' && $request->completion_date) {
                $checklistItems[$itemIndex]['completion_date'] = $request->completion_date;
            }
            
            if ($request->filled('notes')) {
                $checklistItems[$itemIndex]['notes'] = $request->notes;
            }

            $onboarding->update(['checklist_items' => $checklistItems]);

            return response()->json([
                'success' => true,
                'message' => 'Checklist item updated successfully',
                'status' => $checklistItems[$itemIndex]['status'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update checklist item: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Show onboarding dashboard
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
     * HR Team Onboarding Dashboard
     */
    private function hrTeamDashboard()
    {
        $stats = [
            'total_onboardings' => Onboarding::count(),
            'active_onboardings' => Onboarding::whereIn('status', ['not_started', 'in_progress'])->count(),
            'completed_onboardings' => Onboarding::where('status', 'completed')->count(),
            'overdue_onboardings' => Onboarding::where('target_completion_date', '<', Carbon::now())
                ->whereIn('status', ['not_started', 'in_progress'])
                ->count(),
            'onboardings_by_type' => Onboarding::selectRaw('onboarding_type, COUNT(*) as count')
                ->groupBy('onboarding_type')
                ->get(),
            'onboardings_by_department' => Onboarding::selectRaw('hr_departments.name as department, COUNT(hr_onboardings.id) as count')
                ->join('hr_employees', 'hr_onboardings.employee_id', '=', 'hr_employees.id')
                ->join('hr_departments', 'hr_employees.department_id', '=', 'hr_departments.id')
                ->groupBy('hr_departments.id', 'hr_departments.name')
                ->get(),
        ];

        $recentOnboardings = Onboarding::with(['employee', 'employee.department'])
            ->orderBy('start_date', 'desc')
            ->limit(10)
            ->get();

        $overdueOnboardings = Onboarding::where('target_completion_date', '<', Carbon::now())
            ->whereIn('status', ['not_started', 'in_progress'])
            ->with(['employee', 'employee.department'])
            ->orderBy('target_completion_date')
            ->limit(10)
            ->get();

        return view('hr::onboardings.dashboard.hr-team', compact('stats', 'recentOnboardings', 'overdueOnboardings'));
    }

    /**
     * Manager Onboarding Dashboard
     */
    private function managerDashboard($employee)
    {
        $stats = [
            'department_onboardings' => Onboarding::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->count(),
            'active_department_onboardings' => Onboarding::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->whereIn('status', ['not_started', 'in_progress'])->count(),
            'overdue_department_onboardings' => Onboarding::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->where('target_completion_date', '<', Carbon::now())
                ->whereIn('status', ['not_started', 'in_progress'])
                ->count(),
        ];

        $departmentOnboardings = Onboarding::whereHas('employee', function ($q) use ($employee) {
            $q->where('department_id', $employee->department_id);
        })->with(['employee', 'employee.position'])
            ->orderBy('start_date', 'desc')
            ->limit(10)
            ->get();

        return view('hr::onboardings.dashboard.manager', compact('stats', 'departmentOnboardings'));
    }

    /**
     * Employee Onboarding Dashboard
     */
    private function employeeDashboard($employee)
    {
        $onboardings = Onboarding::where('employee_id', $employee->id)
            ->orderBy('start_date', 'desc')
            ->get();

        $currentOnboarding = Onboarding::where('employee_id', $employee->id)
            ->whereIn('status', ['not_started', 'in_progress'])
            ->first();

        $stats = [
            'total_onboardings' => $onboardings->count(),
            'completed_onboardings' => $onboardings->where('status', 'completed')->count(),
            'current_progress' => $currentOnboarding ? $this->calculateProgress($currentOnboarding) : 0,
        ];

        return view('hr::onboardings.dashboard.employee', compact('onboardings', 'currentOnboarding', 'stats'));
    }

    /**
     * Calculate onboarding progress
     */
    private function calculateProgress($onboarding)
    {
        $checklistItems = $onboarding->checklist_items ?? [];
        $totalItems = count($checklistItems);
        
        if ($totalItems === 0) {
            return 0;
        }

        $completedItems = collect($checklistItems)->where('status', 'completed')->count();
        
        return round(($completedItems / $totalItems) * 100, 2);
    }

    /**
     * Show onboarding report
     */
    public function report(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');

        $query = Onboarding::with(['employee', 'employee.department'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $onboardings = $query->get();

        $report = [
            'total_onboardings' => $onboardings->count(),
            'completed_onboardings' => $onboardings->where('status', 'completed')->count(),
            'average_completion_time' => $onboardings->where('status', 'completed')
                ->avg(function ($onboarding) {
                    return (int) Carbon::parse($onboarding->start_date)->diffInDays($onboarding->actual_completion_date, true);
                }),
            'onboardings_by_type' => $onboardings->groupBy('onboarding_type')
                ->map(function ($group) {
                    return $group->count();
                }),
            'onboardings_by_status' => $onboardings->groupBy('status')
                ->map(function ($group) {
                    return $group->count();
                }),
            'department_performance' => $onboardings->groupBy('employee.department.name')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'completed' => $group->where('status', 'completed')->count(),
                        'average_time' => $group->where('status', 'completed')
                            ->avg(function ($onboarding) {
                                return (int) Carbon::parse($onboarding->start_date)->diffInDays($onboarding->actual_completion_date, true);
                            }),
                    ];
                }),
        ];

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();

        return view('hr::onboardings.report', compact('report', 'startDate', 'endDate', 'departments', 'departmentId'));
    }

    /**
     * Export onboarding data
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');

        $query = Onboarding::with(['employee', 'employee.department', 'onboardingManager'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $onboardings = $query->get();

        $filename = "onboarding_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($onboardings) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Employee', 'Department', 'Onboarding Type', 'Status', 'Start Date', 
                'Expected Completion', 'Actual Completion', 'Assigned HR', 'Progress'
            ]);

            // Add data
            foreach ($onboardings as $onboarding) {
                $progress = $this->calculateProgress($onboarding);
                
                fputcsv($file, [
                    $onboarding->employee->first_name . ' ' . $onboarding->employee->last_name,
                    $onboarding->employee->department->name,
                    $onboarding->onboarding_type,
                    $onboarding->status,
                    $onboarding->start_date,
                    $onboarding->target_completion_date,
                    $onboarding->actual_completion_date ?? 'N/A',
                    $onboarding->onboardingManager->first_name . ' ' . $onboarding->onboardingManager->last_name,
                    $progress . '%',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
