<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Attendance;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\WorkSchedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of attendance records
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Attendance::with(['employee', 'employee.department']);

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->where('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('date', '<=', $request->end_date);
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

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if (!$employee) {
            // For development, show all attendance records
            $attendance = $query->orderBy('date', 'desc')->paginate(20);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $attendance = $query->orderBy('date', 'desc')->paginate(20);
                    break;
                case 'manager':
                    $attendance = $query->whereHas('employee', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->orderBy('date', 'desc')->paginate(20);
                    break;
                case 'employee':
                    $attendance = $query->where('employee_id', $employee->id)
                        ->orderBy('date', 'desc')
                        ->paginate(20);
                    break;
                default:
                    $attendance = collect();
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();

        // Calculate statistics
        $stats = $this->calculateAttendanceStats($employee);

        return view('hr::attendances.index', compact('attendance', 'employees', 'departments', 'stats'))->with('attendances', $attendance);
    }

    /**
     * Calculate attendance statistics
     */
    private function calculateAttendanceStats($employee)
    {
        $today = Carbon::today();
        
        if (!$employee) {
            // For development, show all stats
            return [
                'total_employees' => Employee::where('employment_status', 'active')->count(),
                'present_today' => Attendance::where('date', $today)->where('status', 'present')->count(),
                'absent_today' => Attendance::where('date', $today)->where('status', 'absent')->count(),
                'late_today' => Attendance::where('date', $today)->where('status', 'late')->count(),
            ];
        }

        switch ($employee->hr_role) {
            case 'hr_team':
                case 'director':
                return [
                    'total_employees' => Employee::where('employment_status', 'active')->count(),
                    'present_today' => Attendance::where('date', $today)->where('status', 'present')->count(),
                    'absent_today' => Attendance::where('date', $today)->where('status', 'absent')->count(),
                    'late_today' => Attendance::where('date', $today)->where('status', 'late')->count(),
                ];
            case 'manager':
                return [
                    'total_employees' => Employee::where('department_id', $employee->department_id)
                        ->where('employment_status', 'active')->count(),
                    'present_today' => Attendance::whereHas('employee', function($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->where('date', $today)->where('status', 'present')->count(),
                    'absent_today' => Attendance::whereHas('employee', function($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->where('date', $today)->where('status', 'absent')->count(),
                    'late_today' => Attendance::whereHas('employee', function($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->where('date', $today)->where('status', 'late')->count(),
                ];
            case 'employee':
                return [
                    'total_employees' => 1,
                    'present_today' => Attendance::where('employee_id', $employee->id)
                        ->where('date', $today)->where('status', 'present')->count(),
                    'absent_today' => Attendance::where('employee_id', $employee->id)
                        ->where('date', $today)->where('status', 'absent')->count(),
                    'late_today' => Attendance::where('employee_id', $employee->id)
                        ->where('date', $today)->where('status', 'late')->count(),
                ];
            default:
                return [
                    'total_employees' => 0,
                    'present_today' => 0,
                    'absent_today' => 0,
                    'late_today' => 0,
                ];
        }
    }

    /**
     * Show the form for creating a new attendance record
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

        // Get employees based on user role
        if (!$employee || $employee->hr_role === 'hr_team') {
            // HR team can see all employees
            $employees = Employee::with(['position', 'department'])
                ->where('employment_status', 'active')
                ->get();
        } elseif ($employee->isDepartmentScoped()) {
            // Managers can only see their team members
            $employees = Employee::with(['position', 'department'])
                ->where('department_id', $employee->department_id)
                ->where('employment_status', 'active')
                ->get();
        } else {
            $employees = collect();
        }

        $today = Carbon::today()->format('Y-m-d');

        return view('hr::attendances.create', compact('employees', 'today'));
    }

    /**
     * Store a newly created attendance record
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
            'date' => 'required|date',
            'check_in_time' => 'required|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i|after:check_in_time',
            'status' => 'required|in:present,absent,late,early_departure,overtime,leave,holiday',
            'notes' => 'nullable|string|max:500',
            'location' => 'nullable|string|max:255',
            'device_id' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if attendance record already exists for this employee and date
        $existingAttendance = Attendance::where('employee_id', $request->employee_id)
            ->where('date', $request->date)
            ->first();

        if ($existingAttendance) {
            return redirect()->back()
                ->with('error', 'Attendance record already exists for this employee on this date.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Prepare data for creation
            $attendanceData = $request->only([
                'employee_id', 'date', 'check_in_time', 'check_out_time',
                'break_start_time', 'break_end_time', 'status', 'notes',
                'location', 'total_working_hours', 'break_duration', 'overtime_hours'
            ]);

            // Set default values
            $attendanceData['is_approved'] = true;
            $attendanceData['approved_by'] = $user->id ?? 1;
            $attendanceData['approved_at'] = now();
            $attendanceData['check_in_method'] = 'Manual';
            $attendanceData['check_out_method'] = 'Manual';
            $attendanceData['device_info'] = 'Desktop PC';
            $attendanceData['ip_address'] = request()->ip();

            $attendance = Attendance::create($attendanceData);

            DB::commit();

            return redirect()->route('hr.attendances.show', $attendance->id)
                ->with('success', 'Attendance record created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create attendance record: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified attendance record
     */
    public function show($id)
    {
        $attendance = Attendance::with(['employee', 'employee.department', 'employee.position'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all attendance records
                    break;
                case 'manager':
                    // Managers can only see attendance records of employees in their department
                    if ($attendance->employee->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can only see their own attendance records
                    if ($attendance->employee_id !== $employee->id) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        return view('hr::attendances.show', compact('attendance'));
    }

    /**
     * Show the form for editing the specified attendance record
     */
    public function edit($id)
    {
        $attendance = Attendance::findOrFail($id);
        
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

        return view('hr::attendances.edit', compact('attendance', 'employees'));
    }

    /**
     * Update the specified attendance record
     */
    public function update(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);
        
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
            'date' => 'required|date',
            'check_in_time' => 'required|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i|after:check_in_time',
            'status' => 'required|in:present,absent,late,early_departure,overtime,leave,holiday',
            'notes' => 'nullable|string|max:500',
            'location' => 'nullable|string|max:255',
            'device_id' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if attendance record already exists for this employee and date (excluding current record)
        $existingAttendance = Attendance::where('employee_id', $request->employee_id)
            ->where('date', $request->date)
            ->where('id', '!=', $id)
            ->first();

        if ($existingAttendance) {
            return redirect()->back()
                ->with('error', 'Attendance record already exists for this employee on this date.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $attendance->update($request->all());

            // Calculate working hours if check-out time is provided
            if ($request->check_out_time) {
                $checkIn = Carbon::parse($request->date . ' ' . $request->check_in_time);
                $checkOut = Carbon::parse($request->date . ' ' . $request->check_out_time);
                $workingHours = (int) $checkIn->diffInHours($checkOut, true);
                $attendance->update(['working_hours' => $workingHours]);
            }

            DB::commit();

            return redirect()->route('hr.attendances.show', $attendance->id)
                ->with('success', 'Attendance record updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update attendance record: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified attendance record
     */
    public function destroy($id)
    {
        $attendance = Attendance::findOrFail($id);
        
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

            $attendance->delete();

            DB::commit();

            return redirect()->route('hr.attendances.index')
                ->with('success', 'Attendance record deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete attendance record: ' . $e->getMessage());
        }
    }

    /**
     * Show attendance calendar view
     */
    public function calendar(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $startDate = Carbon::parse($month . '-01');
        $endDate = $startDate->copy()->endOfMonth();

        $query = Attendance::with(['employee'])
            ->whereBetween('date', [$startDate, $endDate]);

        if (!$employee) {
            // For development, show all attendance records
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all attendance records
                    break;
                case 'manager':
                    $query->whereHas('employee', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    });
                    break;
                case 'employee':
                    $query->where('employee_id', $employee->id);
                    break;
                default:
                    $query->where('id', 0); // No results
            }
        }

        $attendance = $query->get()->groupBy('date');

        return view('hr::attendances.calendar', compact('attendance', 'month', 'startDate', 'endDate'));
    }

    /**
     * Show attendance report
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
        $departmentId = $request->get('department_id');

        $query = Attendance::with(['employee', 'employee.department'])
            ->whereBetween('date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $attendance = $query->get();

        $report = [
            'total_days' => $attendance->count(),
            'present_days' => $attendance->where('status', 'present')->count(),
            'absent_days' => $attendance->where('status', 'absent')->count(),
            'late_days' => $attendance->where('status', 'late')->count(),
            'overtime_hours' => $attendance->sum('overtime_hours'),
            'total_working_hours' => $attendance->sum('total_working_hours'),
            'attendance_by_employee' => $attendance->groupBy('employee_id')
                ->map(function ($records) {
                    return [
                        'employee' => $records->first()->employee,
                        'total_days' => $records->count(),
                        'present_days' => $records->where('status', 'present')->count(),
                        'absent_days' => $records->where('status', 'absent')->count(),
                        'late_days' => $records->where('status', 'late')->count(),
                        'total_hours' => $records->sum('total_working_hours'),
                        'overtime_hours' => $records->sum('overtime_hours'),
                    ];
                }),
        ];

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();

        return view('hr::attendances.report', compact('report', 'startDate', 'endDate', 'departments', 'departmentId'));
    }

    /**
     * Bulk import attendance records
     */
    public function bulkImport(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        if ($request->isMethod('post')) {
            $validator = Validator::make($request->all(), [
                'attendance_file' => 'required|file|mimes:csv,txt|max:2048',
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            try {
                DB::beginTransaction();

                $file = $request->file('attendance_file');
                $handle = fopen($file->getPathname(), 'r');
                
                $header = fgetcsv($handle);
                $imported = 0;
                $errors = [];

                while (($row = fgetcsv($handle)) !== false) {
                    $data = array_combine($header, $row);
                    
                    try {
                        Attendance::create([
                            'employee_id' => $data['employee_id'],
                            'date' => $data['date'],
                            'check_in_time' => $data['check_in_time'],
                            'check_out_time' => $data['check_out_time'] ?? null,
                            'status' => $data['status'],
                            'notes' => $data['notes'] ?? null,
                        ]);
                        $imported++;
                    } catch (\Exception $e) {
                        $errors[] = "Row " . ($imported + 1) . ": " . $e->getMessage();
                    }
                }

                fclose($handle);
                DB::commit();

                return redirect()->route('hr.attendances.index')
                    ->with('success', "Successfully imported {$imported} attendance records.")
                    ->with('errors', $errors);
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->back()
                    ->with('error', 'Failed to import attendance records: ' . $e->getMessage());
            }
        }

        return view('hr::attendances.bulk-import');
    }

    /**
     * Export attendance data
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
        $departmentId = $request->get('department_id');

        $query = Attendance::with(['employee', 'employee.department'])
            ->whereBetween('date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $attendance = $query->get();

        $filename = "attendance_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($attendance) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Employee ID', 'Employee Name', 'Department', 'Date', 'Check In', 
                'Check Out', 'Status', 'Working Hours', 'Overtime Hours', 'Notes'
            ]);

            // Add data
            foreach ($attendance as $record) {
                fputcsv($file, [
                    $record->employee->employee_id,
                    $record->employee->first_name . ' ' . $record->employee->last_name,
                    $record->employee->department->name,
                    $record->date,
                    $record->check_in_time,
                    $record->check_out_time,
                    $record->status,
                    $record->total_working_hours,
                    $record->overtime_hours,
                    $record->notes,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Show current user's attendance records
     */
    public function myAttendance()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // Get current month's attendance
        $currentMonth = Carbon::now()->startOfMonth();
        $currentDate = Carbon::now();

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereMonth('date', $currentMonth->month)
            ->whereYear('date', $currentMonth->year)
            ->orderBy('date', 'desc')
            ->paginate(31);

        // Calculate attendance statistics
        $stats = [
            'total_days' => $currentMonth->daysInMonth,
            'present_days' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', $currentMonth->month)
                ->whereYear('date', $currentMonth->year)
                ->where('status', 'present')
                ->count(),
            'absent_days' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', $currentMonth->month)
                ->whereYear('date', $currentMonth->year)
                ->where('status', 'absent')
                ->count(),
            'late_days' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', $currentMonth->month)
                ->whereYear('date', $currentMonth->year)
                ->where('status', 'late')
                ->count(),
            'total_hours' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', $currentMonth->month)
                ->whereYear('date', $currentMonth->year)
                ->sum('total_working_hours'),
            'overtime_hours' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', $currentMonth->month)
                ->whereYear('date', $currentMonth->year)
                ->sum('overtime_hours'),
        ];

        // Get today's attendance record
        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->where('date', $currentDate->format('Y-m-d'))
            ->first();

        return view('hr::attendances.my-attendance', compact('attendance', 'stats', 'todayAttendance', 'employee'));
    }

    /**
     * Show team attendance for managers
     */
    public function teamAttendance(Request $request)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Check if user is a department manager (by user_id)
        $department = \Modules\HR\Entities\Department::where('manager_id', $employee->user_id)->first();
        
        // If not a department manager, check if they have manager role
        if (!$department && $employee->hr_role !== 'manager') {
            abort(403, 'Access denied');
        }

        // If they're a department manager but not assigned to a department, use their managed department
        if ($department && !$employee->department_id) {
            $employee->department_id = $department->id;
        }

        $query = Attendance::with(['employee.department', 'employee.position'])
            ->whereHas('employee', function($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            });

        // Apply filters
        if ($request->filled('date')) {
            $query->where('date', $request->date);
        }
        
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        if ($request->filled('employee')) {
            $query->whereHas('employee', function($q) use ($request) {
                $q->where('first_name', 'like', '%' . $request->employee . '%')
                  ->orWhere('last_name', 'like', '%' . $request->employee . '%');
            });
        }

        $attendance = $query->latest('date')->paginate(20);

        // Get team statistics
        $stats = [
            'total_employees' => \Modules\HR\Entities\Employee::where('department_id', $employee->department_id)
                ->where('employment_status', 'active')
                ->count(),
            'present_today' => Attendance::whereHas('employee', function($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->where('date', Carbon::today())->where('status', 'present')->count(),
            'absent_today' => Attendance::whereHas('employee', function($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->where('date', Carbon::today())->where('status', 'absent')->count(),
            'late_today' => Attendance::whereHas('employee', function($q) use ($employee) {
                $q->where('date', Carbon::today())->where('status', 'late');
            })->count(),
        ];

        return view('hr::attendances.team-attendance', compact('attendance', 'stats', 'employee'));
    }

    /**
     * Show the import form
     */
    public function importForm()
    {
        if (! \Modules\HR\Support\HrRole::isHrTeam(Auth::user()?->hrEmployee?->hr_role)) {
            abort(403, 'Access denied. HR team only.');
        }

        return view('hr::attendances.import');
    }

    /**
     * Download sample attendance template
     */
    public function downloadTemplate()
    {
        if (! \Modules\HR\Support\HrRole::isHrTeam(Auth::user()?->hrEmployee?->hr_role)) {
            abort(403, 'Access denied. HR team only.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set column headers with styling
        $headers = [
            'Emp No.', 'AC-No.', 'No.', 'Name', 'Auto-Assign', 'Date', 'Timetable',
            'On duty', 'Off duty', 'Clock In', 'Clock Out', 'Normal', 'Real time',
            'Late', 'Early', 'Absent', 'OT Time', 'Work Time', 'Exception',
            'Must C/In', 'Must C/Out', 'Department', 'NDays', 'WeekEnd', 'Holiday',
            'ATT_Time', 'NDays_OT', 'WeekEnd_OT', 'Holiday_OT'
        ];

        // Set headers in first row
        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column . '1', $header);
            
            // Style the header
            $sheet->getStyle($column . '1')->getFont()->setBold(true);
            $sheet->getStyle($column . '1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE2EFDA');
            $sheet->getStyle($column . '1')->getAlignment()->setHorizontal('center');
            
            // Auto-size columns
            $sheet->getColumnDimension($column)->setAutoSize(true);
            
            $column++;
        }

        // Add sample data rows with actual employee IDs from the system
        $sampleEmployees = \Modules\HR\Entities\Employee::select('employee_id', 'first_name', 'last_name')->limit(5)->get();
        
        $sampleData = [];
        if ($sampleEmployees->count() >= 5) {
            // Use real employee IDs
            foreach ($sampleEmployees as $index => $emp) {
                $sampleData[] = [
                    $emp->employee_id, 
                    sprintf('%03d', $index + 1), 
                    $index + 1, 
                    $emp->first_name . ' ' . $emp->last_name, 
                    1, 
                    date('Y-m-d'), 
                    'Regular', 
                    '09:00', 
                    '17:00', 
                    $index === 1 ? '09:15' : '09:00', // One person late
                    $index === 2 ? '19:00' : '17:00', // One person with overtime
                    '8:00', 
                    $index === 1 ? '7:45' : ($index === 2 ? '10:00' : '8:00'), 
                    $index === 1 ? '00:15' : '00:00', 
                    '00:00', 
                    $index === 3 ? 'Yes' : '', // One person absent
                    $index === 2 ? '2:00' : '0:00', 
                    $index === 1 ? '7.75' : ($index === 2 ? '10.0' : '8.0'), 
                    '', 
                    '09:00', 
                    '17:00', 
                    'Department', 
                    1, 0, 0, 
                    $index === 1 ? '7:45' : ($index === 2 ? '10:00' : '8:00'), 
                    0, 0, 0
                ];
            }
        } else {
            // Fallback sample data if no employees
            $sampleData = [
                ['REPLACE_WITH_YOUR_EMP_ID', '001', 1, 'John Doe', 1, date('Y-m-d'), 'Regular', '09:00', '17:00', '09:00', '17:00', '8:00', '8:00', '00:00', '00:00', '', '0:00', '8.0', '', '09:00', '17:00', 'IT Department', 1, 0, 0, '8:00', 0, 0, 0],
            ];
        }

        $row = 2;
        foreach ($sampleData as $data) {
            $column = 'A';
            foreach ($data as $value) {
                $sheet->setCellValue($column . $row, $value);
                $column++;
            }
            $row++;
        }

        // Add border to all cells with data
        $highestColumn = $sheet->getHighestColumn();
        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle('A1:' . $highestColumn . $highestRow)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Add notes section
        $notesRow = $highestRow + 2;
        $sheet->setCellValue('A' . $notesRow, 'INSTRUCTIONS:');
        $sheet->getStyle('A' . $notesRow)->getFont()->setBold(true);
        
        $notesRow++;
        $sheet->setCellValue('A' . $notesRow, '1. Emp No. is REQUIRED and must match existing employee IDs in the system');
        $notesRow++;
        $sheet->setCellValue('A' . $notesRow, '2. Date is REQUIRED (format: YYYY-MM-DD or DD/MM/YYYY)');
        $notesRow++;
        $sheet->setCellValue('A' . $notesRow, '3. Time format: HH:MM (24-hour format) or decimal hours');
        $notesRow++;
        $sheet->setCellValue('A' . $notesRow, '4. Mark "Yes" in Absent column if employee was absent');
        $notesRow++;
        $sheet->setCellValue('A' . $notesRow, '5. Delete sample rows and add your actual attendance data');
        $notesRow++;
        $sheet->setCellValue('A' . $notesRow, '6. You can include all columns or just the required ones: Emp No., Date, Clock In, Clock Out');

        // Create writer and download
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        
        $filename = 'attendance_import_template_' . date('Y-m-d') . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer->save('php://output');
        exit;
    }

    /**
     * Process attendance import from Excel/CSV
     */
    public function processImport(Request $request)
    {
        if (! \Modules\HR\Support\HrRole::isHrTeam(Auth::user()?->hrEmployee?->hr_role)) {
            abort(403, 'Access denied. HR team only.');
        }

        // Validate file upload
        $validator = Validator::make($request->all(), [
            'attendance_file' => 'required|file|mimes:xlsx,xls,csv|max:10240', // 10MB max
            'import_mode' => 'required|in:skip,update,replace',
            'validate_only' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $file = $request->file('attendance_file');
            $importMode = $request->input('import_mode', 'skip');
            $validateOnly = $request->has('validate_only');

            // Load the Excel file
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            // Extract headers and data
            $headers = array_shift($rows); // First row is headers
            $headers = array_map('trim', $headers);
            
            // DON'T filter empty headers - we need to preserve column indices!

            // Find column indexes
            $columnMap = $this->mapColumns($headers);

            // Check for required columns using === null to handle column index 0
            if ($columnMap['emp_no'] === null || $columnMap['date'] === null) {
                // Generate helpful error message showing what columns we found
                $nonEmptyHeaders = array_filter($headers, function($h) { return !empty($h); });
                $foundColumns = implode(', ', array_slice($nonEmptyHeaders, 0, 10));
                if (count($nonEmptyHeaders) > 10) {
                    $foundColumns .= '... (and ' . (count($nonEmptyHeaders) - 10) . ' more)';
                }
                
                $missingColumns = [];
                if ($columnMap['emp_no'] === null) $missingColumns[] = 'Emp No.';
                if ($columnMap['date'] === null) $missingColumns[] = 'Date';
                
                return redirect()->back()
                    ->with('error', 'Required columns not found: ' . implode(' and ', $missingColumns) . ' are mandatory. Found columns: ' . $foundColumns)
                    ->withInput();
            }

            // Statistics (total = rows we attempt to process; empty/missing emp+date rows are skipped)
            $stats = [
                'total' => 0,
                'imported' => 0,
                'skipped' => 0,
                'failed' => 0,
                'errors' => []
            ];

            // If replace mode, delete existing records (only if not validate_only)
            if ($importMode === 'replace' && !$validateOnly) {
                Attendance::truncate();
            }

            // Process each row
            DB::beginTransaction();
            
            try {
                foreach ($rows as $index => $row) {
                    $rowNumber = $index + 2; // +2 because we removed header and Excel starts at 1
                    
                    // Skip completely empty rows
                    if (empty(array_filter($row))) {
                        continue;
                    }

                    // Skip rows missing required columns (e.g. notes, blank trailing rows)
                    $empNo = $columnMap['emp_no'] !== null ? trim((string) ($row[$columnMap['emp_no']] ?? '')) : '';
                    $dateVal = $columnMap['date'] !== null ? trim((string) ($row[$columnMap['date']] ?? '')) : '';
                    if ($empNo === '' || $dateVal === '') {
                        continue;
                    }

                    $stats['total']++;

                    try {
                        $result = $this->processAttendanceRow($row, $columnMap, $importMode, $validateOnly);
                        
                        if ($result['status'] === 'imported') {
                            $stats['imported']++;
                        } elseif ($result['status'] === 'skipped') {
                            $stats['skipped']++;
                        } elseif ($result['status'] === 'failed') {
                            $stats['failed']++;
                            $stats['errors'][] = "Row {$rowNumber}: " . $result['error'];
                        }
                    } catch (\Exception $e) {
                        $stats['failed']++;
                        $stats['errors'][] = "Row {$rowNumber}: " . $e->getMessage();
                    }
                }

                if (!$validateOnly) {
                    DB::commit();
                    $message = $validateOnly ? 'Validation completed successfully!' : 'Attendance records imported successfully!';
                } else {
                    DB::rollBack();
                    $message = 'Validation completed! No data was imported.';
                }

                // Show errors if any
                if (count($stats['errors']) > 0) {
                    $shown = array_slice($stats['errors'], 0, 20);
                    $more = count($stats['errors']) - count($shown);

                    // Plain strings. The import page escapes each one; cell values must not be HTML.
                    $redirect = redirect()->back()
                        ->with('import_stats', $stats)
                        ->with('error_details', $shown);
                    if ($more > 0) {
                        $redirect->with('error_details_more', $more);
                    }

                    if ($stats['imported'] === 0 && $stats['failed'] > 0) {
                        return $redirect->with('error', 'Import failed - all rows had errors!');
                    }

                    return $redirect->with('warning', $message . ' But some rows had errors.');
                }

                return redirect()->back()
                    ->with('success', $message)
                    ->with('import_stats', $stats);

            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->back()
                    ->with('error', 'Import failed: ' . $e->getMessage())
                    ->withInput();
            }

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error reading file: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Map Excel columns to database fields
     */
    private function mapColumns(array $headers): array
    {
        $map = [
            'emp_no' => null,
            'ac_no' => null,
            'name' => null,
            'date' => null,
            'on_duty' => null,
            'off_duty' => null,
            'clock_in' => null,
            'clock_out' => null,
            'work_time' => null,
            'late' => null,
            'early' => null,
            'absent' => null,
            'ot_time' => null,
            'department' => null,
        ];

        foreach ($headers as $index => $header) {
            if (empty($header)) {
                continue;
            }
            
            // Normalize header: lowercase, trim, remove extra spaces, remove special chars
            $headerLower = strtolower(trim($header));
            $headerNormalized = preg_replace('/[^a-z0-9\s]/', '', $headerLower); // Remove special chars
            $headerNormalized = preg_replace('/\s+/', ' ', $headerNormalized); // Normalize spaces
            $headerCompact = str_replace(' ', '', $headerNormalized); // Version without spaces
            
            // Employee Number variations
            if (in_array($headerLower, ['emp no.', 'emp no', 'empno.', 'empno']) ||
                in_array($headerNormalized, ['emp no', 'employee no', 'employee number', 'emp number']) ||
                in_array($headerCompact, ['empno', 'employeeno', 'employeenumber', 'empnumber', 'empid', 'employeeid'])) {
                $map['emp_no'] = $index;
            }
            // AC Number variations
            elseif (in_array($headerLower, ['ac-no.', 'ac-no', 'ac no.', 'ac no', 'acno.', 'acno']) ||
                    in_array($headerNormalized, ['ac no', 'card no', 'card number']) ||
                    in_array($headerCompact, ['acno', 'cardno', 'cardnumber'])) {
                $map['ac_no'] = $index;
            }
            // Name variations
            elseif (in_array($headerNormalized, ['name', 'employee name', 'emp name', 'full name']) ||
                    in_array($headerCompact, ['name', 'employeename', 'empname', 'fullname'])) {
                $map['name'] = $index;
            }
            // Date variations
            elseif (in_array($headerNormalized, ['date', 'attendance date', 'att date', 'work date']) ||
                    in_array($headerCompact, ['date', 'attendancedate', 'attdate', 'workdate'])) {
                $map['date'] = $index;
            }
            // On Duty variations
            elseif (in_array($headerNormalized, ['on duty', 'scheduled start', 'start time', 'shift start']) ||
                    in_array($headerCompact, ['onduty', 'scheduledstart', 'starttime', 'shiftstart'])) {
                $map['on_duty'] = $index;
            }
            // Off Duty variations
            elseif (in_array($headerNormalized, ['off duty', 'scheduled end', 'end time', 'shift end']) ||
                    in_array($headerCompact, ['offduty', 'scheduledend', 'endtime', 'shiftend'])) {
                $map['off_duty'] = $index;
            }
            // Clock In variations
            elseif (in_array($headerNormalized, ['clock in', 'check in', 'time in', 'in time', 'checkin time']) ||
                    in_array($headerCompact, ['clockin', 'checkin', 'timein', 'intime', 'checkintime'])) {
                $map['clock_in'] = $index;
            }
            // Clock Out variations
            elseif (in_array($headerNormalized, ['clock out', 'check out', 'time out', 'out time', 'checkout time']) ||
                    in_array($headerCompact, ['clockout', 'checkout', 'timeout', 'outtime', 'checkouttime'])) {
                $map['clock_out'] = $index;
            }
            // Work Time variations
            elseif (in_array($headerNormalized, ['work time', 'working hours', 'work hours', 'hours worked', 'total hours']) ||
                    in_array($headerCompact, ['worktime', 'workinghours', 'workhours', 'hoursworked', 'totalhours'])) {
                $map['work_time'] = $index;
            }
            // Late variations
            elseif (in_array($headerNormalized, ['late', 'late time', 'late minutes', 'lateness']) ||
                    in_array($headerCompact, ['late', 'latetime', 'lateminutes', 'lateness'])) {
                $map['late'] = $index;
            }
            // Early variations
            elseif (in_array($headerNormalized, ['early', 'early departure', 'early leave', 'left early']) ||
                    in_array($headerCompact, ['early', 'earlydeparture', 'earlyleave', 'leftearly'])) {
                $map['early'] = $index;
            }
            // Absent variations
            elseif (in_array($headerNormalized, ['absent', 'absence', 'abs']) ||
                    in_array($headerCompact, ['absent', 'absence', 'abs'])) {
                $map['absent'] = $index;
            }
            // Overtime variations
            elseif (in_array($headerNormalized, ['ot time', 'overtime', 'overtime hours', 'ot hours', 'ot']) ||
                    in_array($headerCompact, ['ottime', 'overtime', 'overtimehours', 'othours', 'ot'])) {
                $map['ot_time'] = $index;
            }
            // Department variations
            elseif (in_array($headerNormalized, ['department', 'dept', 'department name']) ||
                    in_array($headerCompact, ['department', 'dept', 'departmentname'])) {
                $map['department'] = $index;
            }
        }

        return $map;
    }

    /**
     * Process a single attendance row
     */
    private function processAttendanceRow(array $row, array $columnMap, string $importMode, bool $validateOnly): array
    {
        // Extract data from row
        $empNo = $columnMap['emp_no'] !== null ? trim($row[$columnMap['emp_no']] ?? '') : '';
        $date = $columnMap['date'] !== null ? trim($row[$columnMap['date']] ?? '') : '';

        // Validate required fields
        if (empty($empNo) || empty($date)) {
            return ['status' => 'failed', 'error' => 'Missing required fields (Emp No. or Date)'];
        }

        // Find employee by employee_id
        $employee = Employee::where('employee_id', $empNo)->first();
        
        if (!$employee) {
            return ['status' => 'failed', 'error' => "Employee not found: {$empNo}"];
        }

        // Parse date
        $parsedDate = $this->parseDate($date);
        if (!$parsedDate) {
            return ['status' => 'failed', 'error' => "Invalid date format: {$date}"];
        }

        // Check for existing record (employee_id = hr_employees.id, not user_id)
        $existing = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $parsedDate)
            ->first();

        if ($existing && $importMode === 'skip') {
            return ['status' => 'skipped', 'error' => 'Duplicate record'];
        }

        // Parse times as H:i:s for DB time columns (hr_attendances has time, not datetime)
        $checkIn = $this->parseTimeOnly($parsedDate, $columnMap['clock_in'] !== null ? ($row[$columnMap['clock_in']] ?? null) : null);
        $checkOut = $this->parseTimeOnly($parsedDate, $columnMap['clock_out'] !== null ? ($row[$columnMap['clock_out']] ?? null) : null);
        $workHours = $columnMap['work_time'] !== null ? $this->parseHours($row[$columnMap['work_time']] ?? null) : null;
        $otHours = $columnMap['ot_time'] !== null ? $this->parseHours($row[$columnMap['ot_time']] ?? null) : 0;
        $status = $this->determineStatus($row, $columnMap);

        // IMPORTANT: Use only columns that exist in hr_attendances (see migration).
        // Do NOT use total_work_hours, late_minutes, etc. — use total_working_hours (int).
        $insertData = [
            'employee_id' => (int) $employee->id,
            'date' => $parsedDate,
            'check_in_time' => $checkIn,
            'check_out_time' => $checkOut,
            'total_working_hours' => $workHours !== null ? (int) round($workHours) : null,
            'overtime_hours' => (int) round($otHours),
            'status' => $status,
            'check_in_method' => 'manual',
            'check_out_method' => 'manual',
            'is_approved' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // If validate only, don't save
        if ($validateOnly) {
            return ['status' => 'imported', 'error' => null];
        }

        // Use DB::table only — never Attendance::create (model uses wrong column names).
        try {
            if ($existing && $importMode === 'update') {
                unset($insertData['created_at']);
                DB::table('hr_attendances')->where('id', $existing->id)->update($insertData);
            } else {
                DB::table('hr_attendances')->insert($insertData);
            }
            return ['status' => 'imported', 'error' => null];
        } catch (\Exception $e) {
            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Parse date from various formats (including Excel serial)
     */
    private function parseDate($dateString): ?string
    {
        if ($dateString === null || $dateString === '') {
            return null;
        }

        try {
            $dateString = trim((string) $dateString);
            
            // Excel serial date (e.g. 45324)
            if (is_numeric($dateString)) {
                $serial = (float) $dateString;
                if ($serial > 1000) { // Excel serials are typically 40000+
                    $utc = (int) (($serial - 25569) * 86400);
                    return gmdate('Y-m-d', $utc);
                }
            }
            
            // Try various date formats
            $formats = ['Y-m-d', 'd/m/Y', 'm/d/Y', 'Y/m/d', 'd-m-Y', 'm-d-Y'];
            foreach ($formats as $format) {
                $date = \DateTime::createFromFormat($format, $dateString);
                if ($date !== false) {
                    return $date->format('Y-m-d');
                }
            }

            // Try Carbon parse as fallback
            $carbon = Carbon::parse($dateString);
            return $carbon->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Parse date and time together
     */
    private function parseDateTime($date, $time): ?string
    {
        if (empty($time)) {
            return null;
        }

        try {
            $timeString = trim($time);
            
            // If time is already a datetime, parse it
            if (strpos($timeString, ' ') !== false || strpos($timeString, 'T') !== false) {
                return Carbon::parse($timeString)->format('Y-m-d H:i:s');
            }

            // Otherwise combine date with time
            return Carbon::parse($date . ' ' . $timeString)->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Parse time only (H:i:s) for DB time columns. Handles Excel numeric serials.
     */
    private function parseTimeOnly($date, $time)
    {
        if ($time === null || $time === '') {
            return null;
        }

        try {
            $timeString = trim((string) $time);
            
            // Excel serial time (e.g. 0.375 = 09:00)
            if (is_numeric($timeString) && (float) $timeString < 1) {
                $seconds = (float) $timeString * 86400;
                return gmdate('H:i:s', (int) $seconds);
            }
            
            if (strpos($timeString, ' ') !== false || strpos($timeString, 'T') !== false) {
                return Carbon::parse($timeString)->format('H:i:s');
            }
            if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $timeString)) {
                return Carbon::parse($date . ' ' . $timeString)->format('H:i:s');
            }
            return Carbon::parse($date . ' ' . $timeString)->format('H:i:s');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Parse hours from various formats (decimal or HH:MM)
     */
    private function parseHours($hoursString): float
    {
        if (empty($hoursString)) {
            return 0;
        }

        $hoursString = trim($hoursString);

        // If it's in HH:MM format
        if (strpos($hoursString, ':') !== false) {
            list($hours, $minutes) = explode(':', $hoursString);
            return (float) $hours + ((float) $minutes / 60);
        }

        // Otherwise treat as decimal
        return (float) $hoursString;
    }

    /**
     * Parse minutes from various formats (number or HH:MM)
     */
    private function parseMinutes($minutesString): int
    {
        if (empty($minutesString)) {
            return 0;
        }

        $minutesString = trim($minutesString);

        // If it's in HH:MM format
        if (strpos($minutesString, ':') !== false) {
            list($hours, $minutes) = explode(':', $minutesString);
            return ((int) $hours * 60) + (int) $minutes;
        }

        // Otherwise treat as minutes
        return (int) $minutesString;
    }

    /**
     * Determine attendance status from row data
     */
    private function determineStatus(array $row, array $columnMap): string
    {
        // Check if marked as absent
        if ($columnMap['absent'] !== null) {
            $absentValue = trim($row[$columnMap['absent']] ?? '');
            if (!empty($absentValue) && strtolower($absentValue) !== 'no' && $absentValue !== '0') {
                return 'absent';
            }
        }

        // Check if there's clock in time
        $clockIn = $columnMap['clock_in'] !== null ? trim($row[$columnMap['clock_in']] ?? '') : '';
        if (empty($clockIn)) {
            return 'absent';
        }

        // Check if late
        $lateMinutes = $columnMap['late'] !== null ? $this->parseMinutes($row[$columnMap['late']] ?? 0) : 0;
        if ($lateMinutes > 0) {
            return 'late';
        }

        // Check if early departure
        $earlyMinutes = $columnMap['early'] !== null ? $this->parseMinutes($row[$columnMap['early']] ?? 0) : 0;
        if ($earlyMinutes > 0) {
            return 'early_departure';
        }

        return 'present';
    }
}
