<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Shift;
use Modules\HR\Entities\WorkSchedule;
use Modules\HR\Entities\Employee;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ShiftController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of shifts
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Shift::with(['workSchedule', 'employees']);

        // Filter by work schedule
        if ($request->filled('work_schedule_id')) {
            $query->where('work_schedule_id', $request->work_schedule_id);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->where('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('date', '<=', $request->end_date);
        }

        // Filter by shift type
        if ($request->filled('shift_type')) {
            $query->where('shift_type', $request->shift_type);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if (!$employee) {
            // For development, show all shifts
            $shifts = $query->orderBy('date', 'desc')->orderBy('start_time')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $shifts = $query->orderBy('date', 'desc')->orderBy('start_time')->paginate(15);
                    break;
                case 'manager':
                    $shifts = $query->whereHas('workSchedule', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->orderBy('date', 'desc')->orderBy('start_time')->paginate(15);
                    break;
                case 'employee':
                    $shifts = $query->whereHas('employees', function ($q) use ($employee) {
                        $q->where('hr_employee_id', $employee->id);
                    })->orderBy('date', 'desc')->orderBy('start_time')->paginate(15);
                    break;
                default:
                    $shifts = collect();
            }
        }

        $workSchedules = WorkSchedule::where('status', 'active')->get();
        $shiftTypes = ['morning', 'afternoon', 'night', 'split', 'overtime', 'weekend'];
        $statuses = ['scheduled', 'in_progress', 'completed', 'cancelled'];

        return view('hr::shifts.index', compact('shifts', 'workSchedules', 'shiftTypes', 'statuses'));
    }

    /**
     * Show the form for creating a new shift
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

        $workSchedules = WorkSchedule::where('status', 'active')->get();
        $employees = Employee::where('employment_status', 'active')->get();
        $shiftTypes = ['morning', 'afternoon', 'night', 'split', 'overtime', 'weekend'];
        $statuses = ['scheduled', 'in_progress', 'completed', 'cancelled'];

        return view('hr::shifts.create', compact('workSchedules', 'employees', 'shiftTypes', 'statuses'));
    }

    /**
     * Store a newly created shift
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
            'work_schedule_id' => 'required|exists:hr_work_schedules,id',
            'date' => 'required|date',
            'shift_type' => 'required|in:morning,afternoon,night,split,overtime,weekend',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'break_duration' => 'required|integer|min:0',
            'total_hours' => 'required|numeric|min:0|max:24',
            'status' => 'required|in:scheduled,in_progress,completed,cancelled',
            'notes' => 'nullable|string',
            'is_overtime' => 'boolean',
            'overtime_rate' => 'nullable|numeric|min:1',
            'required_employees' => 'nullable|integer|min:1',
            'employee_ids' => 'nullable|array',
            'employee_ids.*' => 'exists:hr_employees,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $shift = Shift::create($request->except('employee_ids'));

            // Assign employees if provided
            if ($request->filled('employee_ids')) {
                $shift->employees()->attach($request->employee_ids, [
                    'assigned_at' => Carbon::now(),
                    'status' => 'assigned',
                ]);
            }

            DB::commit();

            return redirect()->route('hr.shifts.show', $shift->id)
                ->with('success', 'Shift created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create shift: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified shift
     */
    public function show($id)
    {
        $shift = Shift::with(['workSchedule', 'employees.department', 'employees.position'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all shifts
                    break;
                case 'manager':
                    // Managers can see shifts for their department
                    if ($shift->workSchedule->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can see shifts they're assigned to
                    if (!$shift->employees->contains('id', $employee->id)) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        $shiftStats = [
            'total_assigned_employees' => $shift->employees->count(),
            'total_hours' => $shift->total_hours,
            'break_duration' => $shift->break_duration,
            'is_overtime' => $shift->is_overtime,
        ];

        return view('hr::shifts.show', compact('shift', 'shiftStats'));
    }

    /**
     * Show the form for editing the specified shift
     */
    public function edit($id)
    {
        $shift = Shift::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $workSchedules = WorkSchedule::where('status', 'active')->get();
        $employees = Employee::where('employment_status', 'active')->get();
        $shiftTypes = ['morning', 'afternoon', 'night', 'split', 'overtime', 'weekend'];
        $statuses = ['scheduled', 'in_progress', 'completed', 'cancelled'];

        return view('hr::shifts.edit', compact('shift', 'workSchedules', 'employees', 'shiftTypes', 'statuses'));
    }

    /**
     * Update the specified shift
     */
    public function update(Request $request, $id)
    {
        $shift = Shift::findOrFail($id);
        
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
            'work_schedule_id' => 'required|exists:hr_work_schedules,id',
            'date' => 'required|date',
            'shift_type' => 'required|in:morning,afternoon,night,split,overtime,weekend',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'break_duration' => 'required|integer|min:0',
            'total_hours' => 'required|numeric|min:0|max:24',
            'status' => 'required|in:scheduled,in_progress,completed,cancelled',
            'notes' => 'nullable|string',
            'is_overtime' => 'boolean',
            'overtime_rate' => 'nullable|numeric|min:1',
            'required_employees' => 'nullable|integer|min:1',
            'employee_ids' => 'nullable|array',
            'employee_ids.*' => 'exists:hr_employees,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $shift->update($request->except('employee_ids'));

            // Update employee assignments if provided
            if ($request->filled('employee_ids')) {
                $shift->employees()->sync($request->employee_ids);
            }

            DB::commit();

            return redirect()->route('hr.shifts.show', $shift->id)
                ->with('success', 'Shift updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update shift: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified shift
     */
    public function destroy($id)
    {
        $shift = Shift::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        try {
            DB::beginTransaction();

            $shift->delete();

            DB::commit();

            return redirect()->route('hr.shifts.index')
                ->with('success', 'Shift deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete shift: ' . $e->getMessage());
        }
    }

    /**
     * Update shift status
     */
    public function updateStatus(Request $request, $id)
    {
        $shift = Shift::findOrFail($id);
        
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
            'status' => 'required|in:scheduled,in_progress,completed,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $shift->update(['status' => $request->status]);
            
            return response()->json([
                'success' => true,
                'message' => 'Shift status updated successfully',
                'status' => $shift->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update status'], 500);
        }
    }

    /**
     * Assign employees to shift
     */
    public function assignEmployees(Request $request, $id)
    {
        $shift = Shift::findOrFail($id);
        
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
                $existingAssignment = $shift->employees()
                    ->where('hr_employee_id', $employeeId)
                    ->where('status', 'assigned')
                    ->first();

                if (!$existingAssignment) {
                    $shift->employees()->attach($employeeId, [
                        'assigned_at' => Carbon::now(),
                        'status' => 'assigned',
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
     * Remove employees from shift
     */
    public function removeEmployees(Request $request, $id)
    {
        $shift = Shift::findOrFail($id);
        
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
            'reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $removed = 0;

            foreach ($request->employee_ids as $employeeId) {
                $shift->employees()->updateExistingPivot($employeeId, [
                    'status' => 'removed',
                    'removed_at' => Carbon::now(),
                    'removal_reason' => $request->reason,
                ]);
                $removed++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully removed {$removed} employees from shift.",
                'removed_count' => $removed,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to remove employees: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Show shift calendar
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
        $workScheduleId = $request->get('work_schedule_id');

        $query = Shift::with(['workSchedule', 'employees'])
            ->whereMonth('date', $month)
            ->whereYear('date', $year);

        if ($workScheduleId) {
            $query->where('work_schedule_id', $workScheduleId);
        }

        if ($employee->hr_role === 'manager') {
            $query->whereHas('workSchedule', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            });
        } elseif ($employee->hr_role === 'employee') {
            $query->whereHas('employees', function ($q) use ($employee) {
                $q->where('hr_employee_id', $employee->id);
            });
        }

        $shifts = $query->get();

        $calendarData = $this->generateCalendarData($month, $year, $shifts);

        $workSchedules = WorkSchedule::where('status', 'active')->get();

        return view('hr::shifts.calendar', compact('calendarData', 'month', 'year', 'workSchedules', 'workScheduleId'));
    }

    /**
     * Generate calendar data for shifts
     */
    private function generateCalendarData($month, $year, $shifts)
    {
        $startDate = Carbon::createFromDate($year, $month, 1);
        $endDate = $startDate->copy()->endOfMonth();
        
        $calendar = [];
        $currentDate = $startDate->copy();

        while ($currentDate <= $endDate) {
            $dayShifts = $shifts->where('date', $currentDate->format('Y-m-d'));
            
            $calendar[$currentDate->format('Y-m-d')] = [
                'date' => $currentDate->copy(),
                'day_of_week' => $currentDate->format('l'),
                'shifts' => $dayShifts,
                'total_shifts' => $dayShifts->count(),
                'total_employees' => $dayShifts->sum(function ($shift) {
                    return $shift->employees->count();
                }),
            ];

            $currentDate->addDay();
        }

        return $calendar;
    }

    /**
     * Show shift dashboard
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
     * HR Team Shift Dashboard
     */
    private function hrTeamDashboard()
    {
        $today = Carbon::today();
        $thisWeek = Carbon::now()->startOfWeek();
        $thisMonth = Carbon::now()->startOfMonth();
        
        $stats = [
            'total_shifts' => Shift::count(),
            'today_shifts' => Shift::where('date', $today)->count(),
            'this_week_shifts' => Shift::whereBetween('date', [$thisWeek, $thisWeek->copy()->endOfWeek()])->count(),
            'this_month_shifts' => Shift::whereBetween('date', [$thisMonth, $thisMonth->copy()->endOfMonth()])->count(),
            'shifts_by_type' => Shift::selectRaw('shift_type, COUNT(*) as count')
                ->groupBy('shift_type')
                ->get(),
            'shifts_by_status' => Shift::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get(),
        ];

        $upcomingShifts = Shift::with(['workSchedule', 'employees'])
            ->where('date', '>=', $today)
            ->where('status', 'scheduled')
            ->orderBy('date')
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        return view('hr::shifts.dashboard.hr-team', compact('stats', 'upcomingShifts'));
    }

    /**
     * Manager Shift Dashboard
     */
    private function managerDashboard($employee)
    {
        $today = Carbon::today();
        $thisWeek = Carbon::now()->startOfWeek();
        
        $stats = [
            'department_shifts_today' => Shift::where('date', $today)
                ->whereHas('workSchedule', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->count(),
            'department_shifts_this_week' => Shift::whereBetween('date', [$thisWeek, $thisWeek->copy()->endOfWeek()])
                ->whereHas('workSchedule', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->count(),
            'department_employees_assigned' => Shift::where('date', '>=', $today)
                ->whereHas('workSchedule', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->with('employees')
                ->get()
                ->sum(function ($shift) {
                    return $shift->employees->count();
                }),
        ];

        $departmentShifts = Shift::where('date', '>=', $today)
            ->whereHas('workSchedule', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['workSchedule', 'employees'])
            ->orderBy('date')
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        return view('hr::shifts.dashboard.manager', compact('stats', 'departmentShifts'));
    }

    /**
     * Employee Shift Dashboard
     */
    private function employeeDashboard($employee)
    {
        $today = Carbon::today();
        $thisWeek = Carbon::now()->startOfWeek();
        
        $myShifts = Shift::where('date', '>=', $today)
            ->whereHas('employees', function ($q) use ($employee) {
                $q->where('hr_employee_id', $employee->id);
            })->with(['workSchedule'])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $stats = [
            'total_upcoming_shifts' => $myShifts->count(),
            'shifts_this_week' => $myShifts->whereBetween('date', [$thisWeek, $thisWeek->copy()->endOfWeek()])->count(),
            'total_hours_this_week' => $myShifts->whereBetween('date', [$thisWeek, $thisWeek->copy()->endOfWeek()])->sum('total_hours'),
        ];

        return view('hr::shifts.dashboard.employee', compact('myShifts', 'stats'));
    }

    /**
     * Show shift report
     */
    public function report(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $workScheduleId = $request->get('work_schedule_id');
        $shiftType = $request->get('shift_type');

        $query = Shift::with(['workSchedule', 'employees'])
            ->whereBetween('date', [$startDate, $endDate]);

        if ($workScheduleId) {
            $query->where('work_schedule_id', $workScheduleId);
        }

        if ($shiftType) {
            $query->where('shift_type', $shiftType);
        }

        $shifts = $query->get();

        $report = [
            'total_shifts' => $shifts->count(),
            'total_hours' => $shifts->sum('total_hours'),
            'total_employees_assigned' => $shifts->sum(function ($shift) {
                return $shift->employees->count();
            }),
            'shifts_by_type' => $shifts->groupBy('shift_type')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_hours' => $group->sum('total_hours'),
                        'total_employees' => $group->sum(function ($shift) {
                            return $shift->employees->count();
                        }),
                    ];
                }),
            'shifts_by_status' => $shifts->groupBy('status')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_hours' => $group->sum('total_hours'),
                    ];
                }),
            'daily_trends' => $shifts->groupBy('date')
                ->map(function ($group) {
                    return [
                        'date' => $group->first()->date,
                        'shifts' => $group->count(),
                        'total_hours' => $group->sum('total_hours'),
                        'total_employees' => $group->sum(function ($shift) {
                            return $shift->employees->count();
                        }),
                    ];
                })->sortBy('date'),
        ];

        $workSchedules = WorkSchedule::where('status', 'active')->get();
        $shiftTypes = ['morning', 'afternoon', 'night', 'split', 'overtime', 'weekend'];

        return view('hr::shifts.report', compact('report', 'startDate', 'endDate', 'workSchedules', 'workScheduleId', 'shiftTypes', 'shiftType'));
    }

    /**
     * Export shift data
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $workScheduleId = $request->get('work_schedule_id');
        $shiftType = $request->get('shift_type');

        $query = Shift::with(['workSchedule', 'employees'])
            ->whereBetween('date', [$startDate, $endDate]);

        if ($workScheduleId) {
            $query->where('work_schedule_id', $workScheduleId);
        }

        if ($shiftType) {
            $query->where('shift_type', $shiftType);
        }

        $shifts = $query->get();

        $filename = "shift_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($shifts) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Date', 'Shift Type', 'Work Schedule', 'Start Time', 'End Time', 'Total Hours',
                'Break Duration', 'Status', 'Assigned Employees', 'Notes'
            ]);

            // Add data
            foreach ($shifts as $shift) {
                $assignedEmployees = $shift->employees->map(function ($employee) {
                    return $employee->first_name . ' ' . $employee->last_name;
                })->implode(', ');
                
                fputcsv($file, [
                    $shift->date,
                    $shift->shift_type,
                    $shift->workSchedule->name,
                    $shift->start_time,
                    $shift->end_time,
                    $shift->total_hours,
                    $shift->break_duration,
                    $shift->status,
                    $assignedEmployees ?: 'None',
                    $shift->notes ?? 'N/A',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
