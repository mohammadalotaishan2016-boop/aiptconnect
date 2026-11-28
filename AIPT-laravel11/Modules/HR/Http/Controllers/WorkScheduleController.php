<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\WorkSchedule;
use Modules\HR\Entities\Employee;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class WorkScheduleController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of work schedules
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = WorkSchedule::with(['employees', 'department']);

        // Filter by schedule type
        if ($request->filled('schedule_type')) {
            $query->where('schedule_type', $request->schedule_type);
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by working days
        if ($request->filled('working_days')) {
            $query->where('working_days', 'like', '%' . $request->working_days . '%');
        }

        if (!$employee) {
            // For development, show all work schedules
            $workSchedules = $query->orderBy('name')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $workSchedules = $query->orderBy('name')->paginate(15);
                    break;
                case 'manager':
                    $workSchedules = $query->where(function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id)
                          ->orWhere('department_id', null); // Company-wide schedules
                    })->orderBy('name')->paginate(15);
                    break;
                case 'employee':
                    $workSchedules = $query->where(function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id)
                          ->orWhere('department_id', null);
                    })->where('status', 'active')->orderBy('name')->paginate(15);
                    break;
                default:
                    $workSchedules = collect();
            }
        }

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $scheduleTypes = ['fixed', 'flexible', 'rotating', 'shift_based', 'remote', 'hybrid'];

        return view('hr::work-schedules.index', compact('workSchedules', 'departments', 'scheduleTypes'));
    }

    /**
     * Show the form for creating a new work schedule
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $scheduleTypes = ['fixed', 'flexible', 'rotating', 'shift_based', 'remote', 'hybrid'];
        $statuses = ['draft', 'active', 'inactive', 'archived'];
        $workingDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        return view('hr::work-schedules.create', compact('departments', 'scheduleTypes', 'statuses', 'workingDays'));
    }

    /**
     * Store a newly created work schedule
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'schedule_type' => 'required|in:fixed,flexible,rotating,shift_based,remote,hybrid',
            'department_id' => 'nullable|exists:hr_departments,id',
            'working_days' => 'required|array',
            'working_days.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'break_duration' => 'required|integer|min:0',
            'total_hours_per_day' => 'required|numeric|min:0|max:24',
            'total_hours_per_week' => 'required|numeric|min:0|max:168',
            'overtime_allowed' => 'boolean',
            'overtime_rate' => 'nullable|numeric|min:1',
            'flexible_start_time' => 'nullable|date_format:H:i',
            'flexible_end_time' => 'nullable|date_format:H:i',
            'remote_days_allowed' => 'nullable|integer|min:0|max:7',
            'status' => 'required|in:draft,active,inactive,archived',
            'effective_date' => 'required|date',
            'expiry_date' => 'nullable|date|after:effective_date',
            'notes' => 'nullable|string',
            'is_default' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $workSchedule = WorkSchedule::create($request->all());

            DB::commit();

            return redirect()->route('hr.work-schedules.show', $workSchedule->id)
                ->with('success', 'Work schedule created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create work schedule: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified work schedule
     */
    public function show($id)
    {
        $workSchedule = WorkSchedule::with(['employees', 'department', 'shifts'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all work schedules
                    break;
                case 'manager':
                    // Managers can see schedules for their department or company-wide
                    if ($workSchedule->department_id && $workSchedule->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can see schedules for their department or company-wide
                    if ($workSchedule->department_id && $workSchedule->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    if ($workSchedule->status !== 'active') {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        $scheduleStats = [
            'total_employees' => $workSchedule->employees->count(),
            'active_employees' => $workSchedule->employees->where('employment_status', 'active')->count(),
            'total_shifts' => $workSchedule->shifts->count(),
            'average_hours_per_week' => $workSchedule->total_hours_per_week,
        ];

        return view('hr::work-schedules.show', compact('workSchedule', 'scheduleStats'));
    }

    /**
     * Show the form for editing the specified work schedule
     */
    public function edit($id)
    {
        $workSchedule = WorkSchedule::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $scheduleTypes = ['fixed', 'flexible', 'rotating', 'shift_based', 'remote', 'hybrid'];
        $statuses = ['draft', 'active', 'inactive', 'archived'];
        $workingDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        return view('hr::work-schedules.edit', compact('workSchedule', 'departments', 'scheduleTypes', 'statuses', 'workingDays'));
    }

    /**
     * Update the specified work schedule
     */
    public function update(Request $request, $id)
    {
        $workSchedule = WorkSchedule::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'schedule_type' => 'required|in:fixed,flexible,rotating,shift_based,remote,hybrid',
            'department_id' => 'nullable|exists:hr_departments,id',
            'working_days' => 'required|array',
            'working_days.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'break_duration' => 'required|integer|min:0',
            'total_hours_per_day' => 'required|numeric|min:0|max:24',
            'total_hours_per_week' => 'required|numeric|min:0|max:168',
            'overtime_allowed' => 'boolean',
            'overtime_rate' => 'nullable|numeric|min:1',
            'flexible_start_time' => 'nullable|date_format:H:i',
            'flexible_end_time' => 'nullable|date_format:H:i',
            'remote_days_allowed' => 'nullable|integer|min:0|max:7',
            'status' => 'required|in:draft,active,inactive,archived',
            'effective_date' => 'required|date',
            'expiry_date' => 'nullable|date|after:effective_date',
            'notes' => 'nullable|string',
            'is_default' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $workSchedule->update($request->all());

            DB::commit();

            return redirect()->route('hr.work-schedules.show', $workSchedule->id)
                ->with('success', 'Work schedule updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update work schedule: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified work schedule
     */
    public function destroy($id)
    {
        $workSchedule = WorkSchedule::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        // Check if work schedule has assigned employees
        if ($workSchedule->employees()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete work schedule with assigned employees.');
        }

        try {
            DB::beginTransaction();

            $workSchedule->delete();

            DB::commit();

            return redirect()->route('hr.work-schedules.index')
                ->with('success', 'Work schedule deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete work schedule: ' . $e->getMessage());
        }
    }

    /**
     * Update work schedule status
     */
    public function updateStatus(Request $request, $id)
    {
        $workSchedule = WorkSchedule::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:draft,active,inactive,archived'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $workSchedule->update(['status' => $request->status]);
            
            return response()->json([
                'success' => true,
                'message' => 'Work schedule status updated successfully',
                'status' => $workSchedule->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update status'], 500);
        }
    }

    /**
     * Assign employees to work schedule
     */
    public function assignEmployees(Request $request, $id)
    {
        $workSchedule = WorkSchedule::findOrFail($id);
        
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
            'employee_ids' => 'required|array',
            'employee_ids.*' => 'exists:hr_employees,id',
            'effective_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $assigned = 0;
            $alreadyAssigned = 0;

            foreach ($request->employee_ids as $employeeId) {
                $existingAssignment = $workSchedule->employees()
                    ->where('hr_employee_id', $employeeId)
                    ->where('status', 'active')
                    ->first();

                if (!$existingAssignment) {
                    $workSchedule->employees()->attach($employeeId, [
                        'effective_date' => $request->effective_date,
                        'status' => 'active',
                        'notes' => $request->notes,
                    ]);
                    $assigned++;
                } else {
                    $alreadyAssigned++;
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully assigned {$assigned} employees. {$alreadyAssigned} were already assigned.",
                'assigned_count' => $assigned,
                'already_assigned_count' => $alreadyAssigned,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to assign employees: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Remove employees from work schedule
     */
    public function removeEmployees(Request $request, $id)
    {
        $workSchedule = WorkSchedule::findOrFail($id);
        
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
            'employee_ids' => 'required|array',
            'employee_ids.*' => 'exists:hr_employees,id',
            'removal_date' => 'required|date',
            'reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $removed = 0;

            foreach ($request->employee_ids as $employeeId) {
                $workSchedule->employees()->updateExistingPivot($employeeId, [
                    'status' => 'inactive',
                    'removal_date' => $request->removal_date,
                    'removal_reason' => $request->reason,
                ]);
                $removed++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully removed {$removed} employees from work schedule.",
                'removed_count' => $removed,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to remove employees: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Show work schedule calendar
     */
    public function calendar(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        $month = $request->get('month', Carbon::now()->month);
        $year = $request->get('year', Carbon::now()->year);

        $workSchedules = WorkSchedule::where('status', 'active')
            ->where(function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id)
                  ->orWhere('department_id', null);
            })
            ->with(['employees', 'shifts'])
            ->get();

        $calendarData = $this->generateCalendarData($month, $year, $workSchedules);

        return view('hr::work-schedules.calendar', compact('calendarData', 'month', 'year', 'workSchedules'));
    }

    /**
     * Generate calendar data for work schedules
     */
    private function generateCalendarData($month, $year, $workSchedules)
    {
        $startDate = Carbon::createFromDate($year, $month, 1);
        $endDate = $startDate->copy()->endOfMonth();
        
        $calendar = [];
        $currentDate = $startDate->copy();

        while ($currentDate <= $endDate) {
            $dayOfWeek = strtolower($currentDate->format('l'));
            
            $daySchedules = $workSchedules->filter(function ($schedule) use ($dayOfWeek) {
                return in_array($dayOfWeek, $schedule->working_days);
            });

            $calendar[$currentDate->format('Y-m-d')] = [
                'date' => $currentDate->copy(),
                'day_of_week' => $dayOfWeek,
                'is_working_day' => $daySchedules->count() > 0,
                'schedules' => $daySchedules,
                'total_employees' => $daySchedules->sum(function ($schedule) {
                    return $schedule->employees->count();
                }),
            ];

            $currentDate->addDay();
        }

        return $calendar;
    }

    /**
     * Show work schedule dashboard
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
     * HR Team Work Schedule Dashboard
     */
    private function hrTeamDashboard()
    {
        $stats = [
            'total_schedules' => WorkSchedule::count(),
            'active_schedules' => WorkSchedule::where('status', 'active')->count(),
            'total_employees_with_schedules' => DB::table('hr_employee_work_schedule')
                ->where('status', 'active')
                ->distinct('hr_employee_id')
                ->count(),
            'schedules_by_type' => WorkSchedule::selectRaw('schedule_type, COUNT(*) as count')
                ->groupBy('schedule_type')
                ->get(),
            'schedules_by_department' => WorkSchedule::selectRaw('hr_departments.name as department, COUNT(hr_work_schedules.id) as count')
                ->leftJoin('hr_departments', 'hr_work_schedules.department_id', '=', 'hr_departments.id')
                ->groupBy('hr_departments.id', 'hr_departments.name')
                ->get(),
        ];

        $recentSchedules = WorkSchedule::with(['department'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $expiringSchedules = WorkSchedule::where('expiry_date', '>=', Carbon::now())
            ->where('expiry_date', '<=', Carbon::now()->addDays(90))
            ->with(['department'])
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();

        return view('hr::work-schedules.dashboard.hr-team', compact('stats', 'recentSchedules', 'expiringSchedules'));
    }

    /**
     * Manager Work Schedule Dashboard
     */
    private function managerDashboard($employee)
    {
        $stats = [
            'department_schedules' => WorkSchedule::where(function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id)
                  ->orWhere('department_id', null);
            })->count(),
            'active_department_schedules' => WorkSchedule::where(function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id)
                  ->orWhere('department_id', null);
            })->where('status', 'active')->count(),
            'department_employees_with_schedules' => DB::table('hr_employee_work_schedule')
                ->join('hr_employees', 'hr_employee_work_schedule.hr_employee_id', '=', 'hr_employees.id')
                ->where('hr_employees.department_id', $employee->department_id)
                ->where('hr_employee_work_schedule.status', 'active')
                ->distinct('hr_employee_work_schedule.hr_employee_id')
                ->count(),
        ];

        $departmentSchedules = WorkSchedule::where(function ($q) use ($employee) {
            $q->where('department_id', $employee->department_id)
              ->orWhere('department_id', null);
        })->with(['employees', 'shifts'])
            ->orderBy('name')
            ->limit(10)
            ->get();

        return view('hr::work-schedules.dashboard.manager', compact('stats', 'departmentSchedules'));
    }

    /**
     * Employee Work Schedule Dashboard
     */
    private function employeeDashboard($employee)
    {
        $mySchedules = $employee->workSchedules()
            ->where('status', 'active')
            ->with(['shifts'])
            ->get();

        $upcomingShifts = collect();
        foreach ($mySchedules as $schedule) {
            $upcomingShifts = $upcomingShifts->merge($schedule->shifts);
        }

        $upcomingShifts = $upcomingShifts
            ->where('date', '>=', Carbon::now()->format('Y-m-d'))
            ->sortBy('date')
            ->take(10);

        $stats = [
            'active_schedules' => $mySchedules->count(),
            'total_working_hours_per_week' => $mySchedules->sum('total_hours_per_week'),
            'upcoming_shifts' => $upcomingShifts->count(),
        ];

        return view('hr::work-schedules.dashboard.employee', compact('mySchedules', 'upcomingShifts', 'stats'));
    }

    /**
     * Show work schedule report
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
        $scheduleType = $request->get('schedule_type');

        $query = WorkSchedule::with(['department', 'employees', 'shifts'])
            ->whereBetween('effective_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($scheduleType) {
            $query->where('schedule_type', $scheduleType);
        }

        $workSchedules = $query->get();

        $report = [
            'total_schedules' => $workSchedules->count(),
            'total_employees' => $workSchedules->sum(function ($schedule) {
                return $schedule->employees->count();
            }),
            'schedules_by_type' => $workSchedules->groupBy('schedule_type')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_employees' => $group->sum(function ($schedule) {
                            return $schedule->employees->count();
                        }),
                        'active_count' => $group->where('status', 'active')->count(),
                    ];
                }),
            'schedules_by_status' => $workSchedules->groupBy('status')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_employees' => $group->sum(function ($schedule) {
                            return $schedule->employees->count();
                        }),
                    ];
                }),
            'working_hours_analysis' => $workSchedules->map(function ($schedule) {
                return [
                    'schedule' => $schedule,
                    'total_weekly_hours' => $schedule->total_hours_per_week,
                    'average_daily_hours' => $schedule->total_hours_per_day,
                    'employee_count' => $schedule->employees->count(),
                ];
            })->sortByDesc('total_weekly_hours'),
        ];

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $scheduleTypes = ['fixed', 'flexible', 'rotating', 'shift_based', 'remote', 'hybrid'];

        return view('hr::work-schedules.report', compact('report', 'startDate', 'endDate', 'departments', 'departmentId', 'scheduleTypes', 'scheduleType'));
    }

    /**
     * Export work schedule data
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
        $scheduleType = $request->get('schedule_type');

        $query = WorkSchedule::with(['department', 'employees', 'shifts'])
            ->whereBetween('effective_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($scheduleType) {
            $query->where('schedule_type', $scheduleType);
        }

        $workSchedules = $query->get();

        $filename = "work_schedule_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($workSchedules) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Schedule Name', 'Type', 'Department', 'Working Days', 'Start Time', 'End Time',
                'Hours Per Day', 'Hours Per Week', 'Status', 'Effective Date', 'Expiry Date', 'Employees'
            ]);

            // Add data
            foreach ($workSchedules as $schedule) {
                $workingDays = implode(', ', $schedule->working_days);
                $employeeCount = $schedule->employees->count();
                
                fputcsv($file, [
                    $schedule->name,
                    $schedule->schedule_type,
                    $schedule->department ? $schedule->department->name : 'Company-wide',
                    $workingDays,
                    $schedule->start_time,
                    $schedule->end_time,
                    $schedule->total_hours_per_day,
                    $schedule->total_hours_per_week,
                    $schedule->status,
                    $schedule->effective_date,
                    $schedule->expiry_date ?? 'N/A',
                    $employeeCount,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
